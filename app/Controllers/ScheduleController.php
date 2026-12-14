<?php
declare(strict_types=1);

class ScheduleController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        $search = trim((string) ($_GET['q'] ?? ''));
        $division = $_GET['division'] ?? 'all';
        $status = $_GET['status'] ?? 'all';
        $viewMode = $_GET['view'] ?? 'table';
        $ragQuery = trim((string) ($_GET['rag_q'] ?? ''));

        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(s.title LIKE ? OR s.pic_name LIKE ? OR s.kamar_assigned LIKE ? OR s.location LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (in_array($division, ['taklim', 'kebersihan', 'dapur', 'keamanan'], true)) {
            $where[] = 's.division = ?';
            $params[] = $division;
        }
        if (in_array($status, ['indexed', 'review', 'archived'], true)) {
            $where[] = 's.sync_status = ?';
            $params[] = $status;
        }

        $sql = "
            SELECT s.*, kd.title AS source_doc_title, kd.version AS source_doc_version
            FROM schedule_entries s
            LEFT JOIN knowledge_documents kd ON s.source_document_id = kd.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(s.sync_status, 'review', 'indexed', 'archived'), s.id ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $schedules = $stmt->fetchAll();

        $counts = [
            'indexed' => (int) $pdo->query("SELECT COUNT(*) FROM schedule_entries WHERE sync_status = 'indexed'")->fetchColumn(),
            'review' => (int) $pdo->query("SELECT COUNT(*) FROM schedule_entries WHERE sync_status = 'review'")->fetchColumn(),
            'divisions' => (int) $pdo->query("SELECT COUNT(DISTINCT division) FROM schedule_entries WHERE sync_status = 'indexed'")->fetchColumn(),
        ];

        $ragResult = null;
        if ($ragQuery !== '') {
            $ragResult = ChatbotService::answerQuestion(['id' => 6, 'code_id' => '24012', 'name' => 'Ahmad Fauzi'], $ragQuery);
        }

        view('schedules/index', [
            'pageTitle' => 'Jadwal Kegiatan & Piket Pesantren',
            'activeNav' => 'schedules',
            'breadcrumbs' => ['AIKA Portal', 'Sekretariat', 'Jadwal & Piket'],
            'currentUser' => $user,
            'schedules' => $schedules,
            'counts' => $counts,
            'search' => $search,
            'divisionFilter' => $division,
            'statusFilter' => $status,
            'viewMode' => $viewMode,
            'ragQuery' => $ragQuery,
            'ragResult' => $ragResult,
        ], 'dashboard');
    }

    public function store(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if (!in_array($user['role'], ['lurah', 'sekretaris'], true)) {
            Auth::flash('Akses Ditolak', 'Hanya Sekretariat dan Lurah yang dapat mengelola jadwal.', 'error');
            redirect('/schedules');
        }

        $rawWaText = trim((string) ($_POST['raw_wa_text'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $division = $_POST['division'] ?? 'taklim';
        $targetAudience = trim((string) ($_POST['target_audience'] ?? 'Santri Putra & Putri'));
        $frequency = trim((string) ($_POST['frequency'] ?? ''));
        $timeRange = trim((string) ($_POST['time_range'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? 'Aula Utama Pondok'));
        $picName = trim((string) ($_POST['pic_name'] ?? $user['name']));
        $kamarAssigned = trim((string) ($_POST['kamar_assigned'] ?? ''));
        $actionMode = $_POST['action_mode'] ?? 'publish';

        if ($rawWaText !== '' && $title === '') {
            $parsed = WaParserService::parseAnnouncement($rawWaText);
            $title = $parsed['title'];
            $division = $parsed['division'];
            $targetAudience = $parsed['target_audience'];
            $frequency = $frequency !== '' ? $frequency : $parsed['frequency'];
            $timeRange = $timeRange !== '' ? $timeRange : $parsed['time_range'];
            $location = $parsed['location'];
            $kamarAssigned = $kamarAssigned !== '' ? $kamarAssigned : $parsed['kamar_assigned'];
        }

        if ($title === '' || $frequency === '' || $timeRange === '') {
            Auth::flash('Data Jadwal Belum Lengkap', 'Nama kegiatan, frekuensi, dan rentang jam wajib diisi (atau tempel pesan WA).', 'error');
            redirect('/schedules');
        }

        $syncStatus = $actionMode === 'draft' ? 'review' : 'indexed';
        $codePrefix = match ($division) {
            'dapur' => 'JDW-DPR',
            'kebersihan' => 'JDW-KBS',
            'keamanan' => 'JDW-KMN',
            default => 'JDW-TKL',
        };
        $schedCode = $codePrefix . '-2026-' . random_int(10, 99);

        $docIdStmt = db()->query("SELECT id FROM knowledge_documents WHERE category IN ('Jadwal & Piket', 'Jadwal & Agenda') AND status = 'active' ORDER BY id DESC LIMIT 1");
        $sourceDocId = $docIdStmt->fetchColumn() ?: null;

        $stmt = db()->prepare("
            INSERT INTO schedule_entries (schedule_code, title, subtitle, division, target_audience, frequency, time_range, location, pic_name, kamar_assigned, source_document_id, raw_wa_text, sync_status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $schedCode,
            $title,
            'Kompilasi Terpadu Sekretariat AIKA',
            $division,
            $targetAudience,
            $frequency,
            $timeRange,
            $location,
            $picName,
            $kamarAssigned !== '' ? $kamarAssigned : null,
            $sourceDocId ? (int) $sourceDocId : null,
            $rawWaText !== '' ? $rawWaText : null,
            $syncStatus,
            (int) $user['id'],
        ]);

        Auth::audit((int) $user['id'], 'CREATE_SCHEDULE', 'schedule', $schedCode, 'success', $user['name'] . " menambahkan jadwal '{$title}' ({$syncStatus}).");
        Auth::flash(
            $syncStatus === 'indexed' ? 'Jadwal Terindeks ke AIKA' : 'Draft Jadwal Disimpan',
            "{$title} ({$frequency}, {$timeRange}) berhasil disimpan."
        );
        redirect('/schedules');
    }

    public function approve(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if (!in_array($user['role'], ['lurah', 'sekretaris'], true)) {
            Auth::flash('Akses Ditolak', '', 'error');
            redirect('/schedules');
        }

        $id = (int) ($_POST['schedule_id'] ?? 0);
        $decision = $_POST['decision'] ?? 'approve';
        $newStatus = $decision === 'archive' ? 'archived' : 'indexed';

        db()->prepare('UPDATE schedule_entries SET sync_status = ? WHERE id = ?')->execute([$newStatus, $id]);
        Auth::audit((int) $user['id'], 'UPDATE_SCHEDULE_STATUS', 'schedule', (string) $id, 'success', $user['name'] . " mengubah status jadwal #{$id} menjadi {$newStatus}.");
        Auth::flash($newStatus === 'indexed' ? 'Jadwal Disetujui & Tersinkron' : 'Jadwal Diarsipkan', 'Perubahan langsung berlaku untuk chatbot santri.');
        redirect('/schedules');
    }

    public function syncAll(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        $count = (int) db()->query("SELECT COUNT(*) FROM schedule_entries WHERE sync_status = 'indexed'")->fetchColumn();
        Auth::audit((int) $user['id'], 'SYNC_SCHEDULES', 'schedule', (string) $count, 'info', $user['name'] . " menyinkronkan {$count} slot jadwal aktif ke chatbot.");
        Auth::flash('Sinkronisasi Chatbot Berhasil', "{$count} jadwal aktif telah tersinkron ke indeks rujukan santri.");
        redirect('/schedules');
    }
}
