<?php
declare(strict_types=1);

class SantriChatController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $pdo = db();
        $tab = $_GET['tab'] ?? 'chat';
        if (!in_array($tab, ['chat', 'sop', 'izin', 'profil'], true)) {
            $tab = 'chat';
        }

        // Load santri list for switcher modal
        $santriList = $pdo->query("SELECT id, code_id, name, kamar FROM users WHERE role = 'santri' AND is_active = 1 ORDER BY id ASC")->fetchAll();

        // Load personal billing & approved simulation reminder ONLY for current user
        $billStmt = $pdo->prepare('SELECT * FROM billing_records WHERE student_user_id = ? ORDER BY id DESC LIMIT 1');
        $billStmt->execute([(int) $user['id']]);
        $personalBilling = $billStmt->fetch() ?: null;

        $remStmt = $pdo->prepare("SELECT * FROM reminder_simulations WHERE recipient_user_id = ? AND approval_status = 'approved' AND simulation_status = 'simulated_sent' ORDER BY id DESC LIMIT 1");
        $remStmt->execute([(int) $user['id']]);
        $personalReminder = $remStmt->fetch() ?: null;

        // Load chat history for this user
        $chatStmt = $pdo->prepare("
            SELECT cc.*, kd.title AS doc_title, kd.version AS doc_version, kd.effective_date,
                   ds.chapter_ref, ds.content_excerpt, u_app.name AS approver_name
            FROM chat_conversations cc
            LEFT JOIN knowledge_documents kd ON cc.matched_document_id = kd.id
            LEFT JOIN document_sections ds ON cc.matched_section_id = ds.id
            LEFT JOIN users u_app ON kd.approved_by = u_app.id
            WHERE cc.user_id = ?
            ORDER BY cc.id ASC
        ");
        $chatStmt->execute([(int) $user['id']]);
        $messages = $chatStmt->fetchAll();

        // Active documents for Arsip SOP tab
        $activeDocs = $pdo->query("
            SELECT kd.*, u.name AS approver_name
            FROM knowledge_documents kd
            LEFT JOIN users u ON kd.approved_by = u.id
            WHERE kd.status = 'active'
            ORDER BY kd.effective_date DESC
        ")->fetchAll();

        // Student's own escalation tickets & official replies
        $escStmt = $pdo->prepare("
            SELECT et.*, u.name AS resolver_name
            FROM escalation_tickets et
            LEFT JOIN users u ON et.resolved_by = u.id
            WHERE et.student_user_id = ?
            ORDER BY et.id DESC
        ");
        $escStmt->execute([(int) $user['id']]);
        $myTickets = $escStmt->fetchAll();

        // Indexed schedules for Kamar Santri tab
        $schedules = $pdo->query("SELECT * FROM schedule_entries WHERE sync_status = 'indexed' ORDER BY id ASC")->fetchAll();

        view('santri/chat', [
            'pageTitle' => 'Chatbot Santri AIKA',
            'currentUser' => $user,
            'activeTab' => $tab,
            'santriList' => $santriList,
            'personalBilling' => $personalBilling,
            'personalReminder' => $personalReminder,
            'messages' => $messages,
            'activeDocs' => $activeDocs,
            'myTickets' => $myTickets,
            'schedules' => $schedules,
        ], 'santri_mobile');
    }

    public function ask(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requireAuth();
        $question = trim((string) ($_POST['question'] ?? ''));
        $isAjax = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        if ($question === '') {
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Silakan tulis pertanyaan terlebih dahulu.']);
                exit;
            }
            Auth::flash('Pertanyaan Kosong', 'Silakan tulis pertanyaan atau pilih topik cepat terlebih dahulu.', 'warning');
            redirect('/santri?tab=chat');
        }

        try {
            $pdo = db();
            // Save user's question
            $insUser = $pdo->prepare("INSERT INTO chat_conversations (user_id, sender_type, message, topic, confidence_score, answer_status) VALUES (?, 'santri', ?, 'pertanyaan', 100, 'verified')");
            $insUser->execute([(int) $user['id'], $question]);
            $userMsgId = (int) $pdo->lastInsertId();

            // Compute grounded answer
            $result = ChatbotService::answerQuestion($user, $question);

            // Save AIKA reply
            $insAi = $pdo->prepare("INSERT INTO chat_conversations (user_id, sender_type, message, topic, matched_document_id, matched_section_id, confidence_score, answer_status) VALUES (?, 'aika', ?, ?, ?, ?, ?, ?)");
            $insAi->execute([
                (int) $user['id'],
                $result['message'],
                $result['topic'],
                $result['matched_document_id'],
                $result['matched_section_id'],
                $result['confidence_score'],
                $result['answer_status'],
            ]);
            $aiMsgId = (int) $pdo->lastInsertId();

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                $nowWib = date('d M H:i') . ' WIB';
                echo json_encode([
                    'ok' => true,
                    'user_message' => [
                        'id' => $userMsgId,
                        'message' => $question,
                        'created_at_wib' => $nowWib,
                    ],
                    'ai_message' => [
                        'id' => $aiMsgId,
                        'message' => $result['message'],
                        'topic' => $result['topic'],
                        'answer_status' => $result['answer_status'],
                        'created_at_wib' => $nowWib,
                    ],
                    'csrf_token' => Auth::csrfToken(),
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        } catch (Throwable $e) {
            error_log('[AIKA SantriChatController::ask] ' . $e->getMessage());
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Terjadi gangguan pada server saat memproses pertanyaan. Silakan coba lagi.']);
                exit;
            }
            Auth::flash('Gangguan Server', 'Terjadi kesalahan saat memproses pertanyaan.', 'error');
        }

        redirect('/santri?tab=chat#bottom-thread');
    }

    public function feedback(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requireAuth();
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $feedback = $_POST['feedback'] ?? 'helpful';
        if (!in_array($feedback, ['helpful', 'flagged'], true)) {
            $feedback = 'helpful';
        }

        $stmt = db()->prepare('UPDATE chat_conversations SET feedback = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$feedback, $convId, (int) $user['id']]);

        if ($feedback === 'helpful') {
            Auth::flash('Terima Kasih (Jazakumullah Khair)', 'Penilaian kesesuaian rujukan telah dicatat.');
        } else {
            Auth::flash('Laporan Ketidaksesuaian Dicatat', 'Pengurus Sekretariat akan meninjau kembali kutipan jawaban ini.', 'warning');
        }
        redirect('/santri?tab=chat');
    }

    public function escalate(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requireAuth();
        $questionText = trim((string) ($_POST['question_text'] ?? ''));
        $category = $_POST['category'] ?? 'lainnya';
        $convId = !empty($_POST['conversation_id']) ? (int) $_POST['conversation_id'] : null;

        if ($questionText === '') {
            Auth::flash('Gagal Mengirim Tiket', 'Isi pertanyaan atau permohonan tidak boleh kosong.', 'error');
            redirect('/santri?tab=izin');
        }

        $allowedCat = ['sarpras', 'perizinan', 'piket', 'finansial', 'lainnya'];
        if (!in_array($category, $allowedCat, true)) {
            $category = 'lainnya';
        }

        $assignedRole = match ($category) {
            'finansial' => 'bendahara',
            'piket' => 'sekretaris',
            default => 'lurah',
        };
        $priority = in_array($category, ['perizinan', 'sarpras'], true) ? 'urgent' : 'normal';
        $ticketCode = '#AIKA-ESK-' . random_int(2500, 9999);

        $pdo = db();
        $stmt = $pdo->prepare("
            INSERT INTO escalation_tickets (ticket_code, student_user_id, conversation_id, category, assigned_role, priority, question_text, ai_detection_note, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')
        ");
        $stmt->execute([
            $ticketCode,
            (int) $user['id'],
            $convId,
            $category,
            $assignedRole,
            $priority,
            $questionText,
            $category === 'finansial'
                ? 'Privat Finansial: Permohonan syahriah diteruskan khusus ke Bendahara Pondok (Ust. Hanif).'
                : 'Dieskalasikan oleh santri dari antarmuka SCR-01 karena belum tersedia / membutuhkan keputusan pengurus.',
        ]);

        if ($convId) {
            $pdo->prepare("UPDATE chat_conversations SET answer_status = 'escalated' WHERE id = ? AND user_id = ?")
                ->execute([$convId, (int) $user['id']]);
        }

        Auth::audit(
            (int) $user['id'],
            'CREATE_ESCALATION',
            'escalation_ticket',
            $ticketCode,
            'info',
            sprintf('%s mengajukan tiket eskalasi %s ke %s.', $user['name'], $ticketCode, strtoupper($assignedRole))
        );

        Auth::flash('Tiket Eskalasi Terkirim (' . $ticketCode . ')', 'Pertanyaan Anda telah masuk ke meja ' . ucfirst($assignedRole) . ' Pondok.');
        redirect('/santri?tab=izin');
    }

    public function resetChat(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requireAuth();
        db()->prepare('DELETE FROM chat_conversations WHERE user_id = ?')->execute([(int) $user['id']]);
        Auth::flash('Percakapan Direset', 'Riwayat obrolan simulasi Anda telah dibersihkan.', 'info');
        redirect('/santri?tab=chat');
    }

    public function confirmBillingNote(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requireAuth();
        $method = trim((string) ($_POST['method'] ?? 'Tunai ke Kantor Bendahara'));
        $note = trim((string) ($_POST['note'] ?? ''));

        $msg = sprintf(
            'Konfirmasi rencana pembayaran syahriah (%s). Catatan santri: %s',
            $method,
            $note !== '' ? $note : 'Akan segera diserahkan ke Ust. Hanif.'
        );
        $ticketCode = '#AIKA-SYH-' . random_int(2500, 9999);

        db()->prepare("
            INSERT INTO escalation_tickets (ticket_code, student_user_id, category, assigned_role, priority, question_text, ai_detection_note, status)
            VALUES (?, ?, 'finansial', 'bendahara', 'normal', ?, 'Privat Finansial: Konfirmasi pembayaran santri khusus Bendahara.', 'open')
        ")->execute([$ticketCode, (int) $user['id'], $msg]);

        Auth::flash('Konfirmasi Terkirim ke Bendahara', 'Nomor rujukan ' . $ticketCode . ' telah diteruskan secara privat kepada Ust. Hanif.');
        redirect('/santri?tab=chat');
    }
}
