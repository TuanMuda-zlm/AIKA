<?php
declare(strict_types=1);

class DashboardController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        $activeDocsCount = (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'active'")->fetchColumn();
        $archivedDocsCount = (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'archived'")->fetchColumn();
        $pendingDocsCount = (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'pending_approval'")->fetchColumn();

        $indexedSchedulesCount = (int) $pdo->query("SELECT COUNT(*) FROM schedule_entries WHERE sync_status = 'indexed'")->fetchColumn();
        $activeDivisionsCount = (int) $pdo->query("SELECT COUNT(DISTINCT division) FROM schedule_entries WHERE sync_status = 'indexed'")->fetchColumn();

        $openTicketsCount = (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE status IN ('open', 'in_review')")->fetchColumn();
        $urgentTicketsCount = (int) $pdo->query("SELECT COUNT(*) FROM escalation_tickets WHERE status IN ('open', 'in_review') AND priority = 'urgent'")->fetchColumn();

        // Aggregate billing stats (safe for aggregate view, detailed view only in SCR-05 for Bendahara)
        $totalBills = (int) $pdo->query("SELECT COUNT(*) FROM billing_records")->fetchColumn();
        $paidBills = (int) $pdo->query("SELECT COUNT(*) FROM billing_records WHERE payment_status = 'Lunas'")->fetchColumn();
        $compliancePct = $totalBills > 0 ? round(($paidBills / $totalBills) * 100) : 0;

        // Filter stream
        $streamFilter = $_GET['filter'] ?? 'all';
        $whereSql = "WHERE cc.sender_type = 'santri'";
        if ($streamFilter === 'verified') {
            $whereSql .= " AND EXISTS (SELECT 1 FROM chat_conversations r WHERE r.user_id = cc.user_id AND r.id = cc.id + 1 AND r.answer_status = 'verified')";
        } elseif ($streamFilter === 'escalated') {
            $whereSql .= " AND (cc.answer_status = 'escalated' OR cc.answer_status = 'not_found')";
        } elseif ($streamFilter === 'financial') {
            $whereSql .= " AND cc.answer_status = 'financial_private'";
        }

        $streamSql = "
            SELECT cc.*, u.name AS student_name, u.code_id AS student_nis, u.kamar,
                   kd.title AS doc_title, ds.chapter_ref
            FROM chat_conversations cc
            INNER JOIN users u ON cc.user_id = u.id
            LEFT JOIN knowledge_documents kd ON cc.matched_document_id = kd.id
            LEFT JOIN document_sections ds ON cc.matched_section_id = ds.id
            {$whereSql}
            ORDER BY cc.id DESC
            LIMIT 12
        ";
        $questionStream = $pdo->query($streamSql)->fetchAll();

        // Top documents summary
        $corpusDocs = $pdo->query("
            SELECT kd.*, u.name AS approver_name
            FROM knowledge_documents kd
            LEFT JOIN users u ON kd.approved_by = u.id
            WHERE kd.status IN ('active', 'pending_approval')
            ORDER BY FIELD(kd.status, 'active', 'pending_approval'), kd.id ASC
            LIMIT 5
        ")->fetchAll();

        // Gemini API connection health status (server-side check, never exposes key)
        $geminiStatus = class_exists('GeminiClient') ? GeminiClient::healthCheck() : [
            'ok' => false,
            'status_label' => 'Tidak Aktif',
            'message' => 'GeminiClient belum dimuat.',
            'model' => '',
        ];

        // Sandbox Test Prompt result (if submitted)
        $testPromptResult = null;
        $testPromptQuery = trim((string) ($_GET['test_prompt'] ?? ''));
        if ($testPromptQuery !== '') {
            $dummySantri = ['id' => 6, 'code_id' => '24012', 'name' => 'Ahmad Fauzi'];
            $testPromptResult = ChatbotService::answerQuestion($dummySantri, $testPromptQuery);
            if (!empty($testPromptResult['matched_document_id'])) {
                $dStmt = $pdo->prepare('SELECT title, version FROM knowledge_documents WHERE id = ?');
                $dStmt->execute([$testPromptResult['matched_document_id']]);
                $testPromptResult['doc'] = $dStmt->fetch();
            }
        }

        view('dashboard/overview', [
            'pageTitle' => 'Overview Pengurus',
            'activeNav' => 'overview',
            'breadcrumbs' => ['AIKA Portal', 'Overview Pengurus'],
            'currentUser' => $user,
            'activeDocsCount' => $activeDocsCount,
            'archivedDocsCount' => $archivedDocsCount,
            'pendingDocsCount' => $pendingDocsCount,
            'indexedSchedulesCount' => $indexedSchedulesCount,
            'activeDivisionsCount' => $activeDivisionsCount,
            'openTicketsCount' => $openTicketsCount,
            'urgentTicketsCount' => $urgentTicketsCount,
            'compliancePct' => $compliancePct,
            'paidBills' => $paidBills,
            'totalBills' => $totalBills,
            'streamFilter' => $streamFilter,
            'questionStream' => $questionStream,
            'corpusDocs' => $corpusDocs,
            'testPromptQuery' => $testPromptQuery,
            'testPromptResult' => $testPromptResult,
            'geminiStatus' => $geminiStatus,
        ], 'dashboard');
    }

    public function exportLogs(): void
    {
        $user = Auth::requirePengurus();
        $rows = db()->query("
            SELECT al.created_at, u.name AS actor, al.action, al.object_type, al.object_id, al.severity, al.description
            FROM audit_logs al
            LEFT JOIN users u ON al.actor_user_id = u.id
            ORDER BY al.id DESC
        ")->fetchAll();

        Auth::audit((int) $user['id'], 'EXPORT_AUDIT_CSV', 'audit_log', 'all', 'info', $user['name'] . ' mengekspor log audit sistem AIKA.');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="aika-audit-log-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Waktu', 'Aktor', 'Aksi', 'Objek', 'ID Objek', 'Level', 'Keterangan']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['created_at'],
                $r['actor'] ?? 'Sistem',
                $r['action'],
                $r['object_type'],
                $r['object_id'],
                $r['severity'],
                $r['description'],
            ]);
        }
        fclose($out);
        exit;
    }
}
