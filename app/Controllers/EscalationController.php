<?php
declare(strict_types=1);

class EscalationController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        $tab = $_GET['tab'] ?? 'all';
        $search = trim((string) ($_GET['q'] ?? ''));
        $selectedId = (int) ($_GET['ticket'] ?? 0);

        $where = ['1=1'];
        $params = [];

        if ($tab === 'lurah') {
            $where[] = "et.assigned_role = 'lurah' AND et.status IN ('open', 'in_review')";
        } elseif ($tab === 'sekretaris') {
            $where[] = "et.assigned_role = 'sekretaris' AND et.status IN ('open', 'in_review')";
        } elseif ($tab === 'bendahara') {
            $where[] = "et.assigned_role = 'bendahara' AND et.status IN ('open', 'in_review')";
        } elseif ($tab === 'resolved') {
            $where[] = "et.status IN ('resolved', 'closed')";
        } else {
            $where[] = "et.status IN ('open', 'in_review')";
        }

        if ($search !== '') {
            $where[] = '(et.ticket_code LIKE ? OR et.question_text LIKE ? OR u.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        $sql = "
            SELECT et.*, u.name AS student_name, u.code_id AS student_nis, u.kamar,
                   ur.name AS resolver_name
            FROM escalation_tickets et
            INNER JOIN users u ON et.student_user_id = u.id
            LEFT JOIN users ur ON et.resolved_by = ur.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(et.priority, 'urgent', 'normal'), et.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $tickets = $stmt->fetchAll();

        // Pick active ticket for right-side drawer (must not expose private financial ticket to non-bendahara!)
        $activeTicket = null;
        foreach ($tickets as $t) {
            $isLockedFin = ($t['category'] === 'finansial' && $user['role'] !== 'bendahara');
            if ($selectedId > 0 && (int) $t['id'] === $selectedId && !$isLockedFin) {
                $activeTicket = $t;
                break;
            }
            if ($activeTicket === null && !$isLockedFin) {
                $activeTicket = $t;
            }
        }

        $counts = [
            'all_open' => (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE status IN ('open', 'in_review')")->fetchColumn(),
            'lurah' => (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE assigned_role = 'lurah' AND status IN ('open', 'in_review')")->fetchColumn(),
            'sekretaris' => (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE assigned_role = 'sekretaris' AND status IN ('open', 'in_review')")->fetchColumn(),
            'bendahara' => (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE assigned_role = 'bendahara' AND status IN ('open', 'in_review')")->fetchColumn(),
            'resolved' => (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE status IN ('resolved', 'closed')")->fetchColumn(),
        ];

        view('escalations/index', [
            'pageTitle' => 'Manajemen Eskalasi & Tiket Santri',
            'activeNav' => 'escalations',
            'breadcrumbs' => ['AIKA Portal', 'Eskalasi Pertanyaan'],
            'currentUser' => $user,
            'tickets' => $tickets,
            'activeTicket' => $activeTicket,
            'counts' => $counts,
            'tab' => $tab,
            'search' => $search,
        ], 'dashboard');
    }

    public function resolve(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        $pdo = db();

        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $actionType = $_POST['action_type'] ?? 'reply';
        $replyText = trim((string) ($_POST['official_reply'] ?? ''));
        $syncToSop = !empty($_POST['sync_to_sop_draft']);

        $stmt = $pdo->prepare('SELECT * FROM escalation_tickets WHERE id = ? LIMIT 1');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch();

        if (!$ticket) {
            Auth::flash('Tiket Tidak Ditemukan', '', 'error');
            redirect('/escalations');
        }

        // Strict financial privacy check
        if ($ticket['category'] === 'finansial' && $user['role'] !== 'bendahara') {
            Auth::audit((int) $user['id'], '403_BLOCKED', 'escalation_ticket', (string) $ticket['ticket_code'], 'critical', $user['name'] . ' mencoba menanggapi tiket finansial privat.');
            Auth::flash('Akses Ditolak', 'Tiket finansial hanya dapat ditangani oleh Bendahara Pondok (Ust. Hanif).', 'error');
            redirect('/escalations');
        }

        if ($actionType === 'reassign') {
            $newRole = $_POST['assigned_role'] ?? 'sekretaris';
            if (!in_array($newRole, ['lurah', 'sekretaris', 'bendahara'], true)) {
                $newRole = 'sekretaris';
            }
            $pdo->prepare("UPDATE escalation_tickets SET assigned_role = ?, status = 'in_review' WHERE id = ?")->execute([$newRole, $ticketId]);
            Auth::audit((int) $user['id'], 'REASSIGN_TICKET', 'escalation_ticket', (string) $ticket['ticket_code'], 'info', $user['name'] . " mengalihkan tiket {$ticket['ticket_code']} ke {$newRole}.");
            Auth::flash('Tiket Dialihkan', "Tiket {$ticket['ticket_code']} diteruskan ke meja " . ucfirst($newRole) . '.');
            redirect('/escalations');
        }

        if ($replyText === '') {
            Auth::flash('Respon Kosong', 'Tuliskan jawaban resmi untuk santri sebelum mengirim.', 'error');
            redirect('/escalations?ticket=' . $ticketId);
        }

        $pdo->prepare("
            UPDATE escalation_tickets
            SET status = 'resolved', official_reply = ?, sync_to_sop_draft = ?, resolved_by = ?, resolved_at = NOW()
            WHERE id = ?
        ")->execute([$replyText, $syncToSop ? 1 : 0, (int) $user['id'], $ticketId]);

        // Deliver official reply directly into the student's SCR-01 chat thread
        $pdo->prepare("
            INSERT INTO chat_conversations (user_id, sender_type, message, topic, confidence_score, answer_status)
            VALUES (?, 'pengurus', ?, ?, 100, 'verified')
        ")->execute([
            (int) $ticket['student_user_id'],
            "[Balasan Resmi {$ticket['ticket_code']} oleh {$user['name']}]\n" . $replyText,
            $ticket['category'],
        ]);

        // Optionally create SOP draft in SCR-03 to close the knowledge gap!
        if ($syncToSop) {
            $docCode = 'SOP-DRF-' . date('Y') . '-' . random_int(10, 99);
            $docTitle = 'Draf Kebijakan: ' . mb_substr($ticket['question_text'], 0, 55) . '...';
            $pdo->prepare("
                INSERT INTO knowledge_documents (doc_code, title, category, audience, version, page_count, effective_date, changelog, status, uploaded_by)
                VALUES (?, ?, 'SOP & Tata Tertib', 'Santri Putra & Putri', '1.0', 1, CURDATE(), ?, 'pending_approval', ?)
            ")->execute([$docCode, $docTitle, 'Diturunkan dari resolusi tiket ' . $ticket['ticket_code'] . ': ' . $replyText, (int) $user['id']]);
            $newDocId = (int) $pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO document_sections (document_id, chapter_ref, section_title, keywords, content_excerpt, full_text)
                VALUES (?, 'Ketentuan Tambahan', ?, ?, ?, ?)
            ")->execute([
                $newDocId,
                $docTitle,
                mb_strtolower($ticket['question_text']),
                $replyText,
                $replyText,
            ]);
        }

        Auth::audit((int) $user['id'], 'RESOLVE_ESCALATION', 'escalation_ticket', (string) $ticket['ticket_code'], 'success', $user['name'] . " menjawab tiket {$ticket['ticket_code']} ke akun santri." . ($syncToSop ? ' Draf SOP baru dibuat.' : ''));
        Auth::flash('Jawaban Resmi Terkirim', "Balasan untuk {$ticket['ticket_code']} telah dikirim ke SCR-01 Santri." . ($syncToSop ? ' Draf SOP ditambahkan ke SCR-03.' : ''));
        redirect('/escalations');
    }
}
