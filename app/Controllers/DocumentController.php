<?php
declare(strict_types=1);

class DocumentController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = $_GET['status'] ?? 'all';
        $category = $_GET['category'] ?? 'all';

        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(kd.title LIKE ? OR kd.doc_code LIKE ? OR kd.changelog LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (in_array($status, ['active', 'pending_approval', 'archived'], true)) {
            $where[] = 'kd.status = ?';
            $params[] = $status;
        }
        if ($category !== 'all' && $category !== '') {
            $where[] = 'kd.category = ?';
            $params[] = $category;
        }

        $sql = "
            SELECT kd.*, u_up.name AS uploader_name, u_up.sub_role_label AS uploader_role,
                   u_app.name AS approver_name
            FROM knowledge_documents kd
            LEFT JOIN users u_up ON kd.uploaded_by = u_up.id
            LEFT JOIN users u_app ON kd.approved_by = u_app.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(kd.status, 'pending_approval', 'active', 'archived'), kd.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        // Sections mapped by document_id for quick citation preview
        $secRows = $pdo->query('SELECT * FROM document_sections ORDER BY id ASC')->fetchAll();
        $sectionsByDoc = [];
        foreach ($secRows as $sr) {
            $sectionsByDoc[(int) $sr['document_id']][] = $sr;
        }

        // Counts
        $counts = [
            'active' => (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'active'")->fetchColumn(),
            'pending' => (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'pending_approval'")->fetchColumn(),
            'archived' => (int) $pdo->query("SELECT COUNT(*) FROM knowledge_documents WHERE status = 'archived'")->fetchColumn(),
        ];

        // Recent document audit logs
        $auditLogs = $pdo->query("
            SELECT al.*, u.name AS actor_name
            FROM audit_logs al
            LEFT JOIN users u ON al.actor_user_id = u.id
            WHERE al.object_type IN ('document', 'corpus')
            ORDER BY al.id DESC
            LIMIT 6
        ")->fetchAll();

        view('documents/index', [
            'pageTitle' => 'Dokumen & Basis Pengetahuan',
            'activeNav' => 'documents',
            'breadcrumbs' => ['AIKA Portal', 'Sekretariat', 'Dokumen & Basis Pengetahuan'],
            'currentUser' => $user,
            'documents' => $documents,
            'sectionsByDoc' => $sectionsByDoc,
            'counts' => $counts,
            'auditLogs' => $auditLogs,
            'search' => $search,
            'statusFilter' => $status,
            'categoryFilter' => $category,
        ], 'dashboard');
    }

    public function store(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if (!in_array($user['role'], ['lurah', 'sekretaris'], true)) {
            Auth::flash('Akses Ditolak', 'Hanya Sekretaris atau Lurah yang dapat mengunggah dokumen.', 'error');
            redirect('/documents');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $docCode = strtoupper(trim((string) ($_POST['doc_code'] ?? '')));
        $version = ltrim(trim((string) ($_POST['version'] ?? '1.0')), 'vV');
        $category = trim((string) ($_POST['category'] ?? 'SOP & Tata Tertib'));
        $audience = trim((string) ($_POST['audience'] ?? 'Santri Putra & Putri'));
        $effectiveDate = trim((string) ($_POST['effective_date'] ?? date('Y-m-d')));
        $changelog = trim((string) ($_POST['changelog'] ?? ''));
        $chapterRef = trim((string) ($_POST['chapter_ref'] ?? 'Pasal 1 Ayat 1'));
        $keywords = trim((string) ($_POST['keywords'] ?? ''));
        $excerpt = trim((string) ($_POST['content_excerpt'] ?? ''));
        $autoArchive = !empty($_POST['auto_archive']);

        if ($title === '' || $version === '') {
            Auth::flash('Validasi Gagal', 'Judul dokumen dan nomor versi wajib diisi.', 'error');
            redirect('/documents');
        }

        if ($docCode === '') {
            $docCode = 'SOP-ALB-' . date('Y') . '-' . random_int(10, 99);
        }

        $fileName = null;
        $fileHash = hash('sha256', $title . $version . microtime(true));
        $pageCount = 1;

        if (!empty($_FILES['pdf_file']['name'])) {
            $err = (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_OK) {
                Auth::flash('Gagal Unggah Berkas', 'Terjadi kesalahan saat mengunggah file PDF.', 'error');
                redirect('/documents');
            }
            $size = (int) ($_FILES['pdf_file']['size'] ?? 0);
            if ($size > 10 * 1024 * 1024) {
                Auth::flash('Berkas Terlalu Besar', 'Ukuran berkas PDF maksimal 10 MB.', 'error');
                redirect('/documents');
            }
            $ext = strtolower(pathinfo((string) $_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                Auth::flash('Format Berkas Ditolak', 'Format berkas wajib .PDF agar terindeks aman.', 'error');
                redirect('/documents');
            }

            if (!is_dir(STORAGE_CORPUS_DIR)) {
                mkdir(STORAGE_CORPUS_DIR, 0775, true);
            }
            $safeBase = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', pathinfo((string) $_FILES['pdf_file']['name'], PATHINFO_FILENAME));
            $fileName = $safeBase . '_v' . preg_replace('/[^0-9.]+/', '', $version) . '_' . time() . '.pdf';
            $dest = STORAGE_CORPUS_DIR . DIRECTORY_SEPARATOR . $fileName;
            move_uploaded_file((string) $_FILES['pdf_file']['tmp_name'], $dest);
            $fileHash = hash_file('sha256', $dest) ?: $fileHash;
        }

        $pdo = db();
        $isLurah = $user['role'] === 'lurah';
        $status = $isLurah ? 'active' : 'pending_approval';

        if ($isLurah && $autoArchive) {
            $arch = $pdo->prepare("UPDATE knowledge_documents SET status = 'archived', expiry_date = CURDATE() WHERE (doc_code = ? OR title = ?) AND status = 'active'");
            $arch->execute([$docCode, $title]);
        }

        $stmt = $pdo->prepare("
            INSERT INTO knowledge_documents (doc_code, title, category, audience, version, file_path, file_hash, page_count, effective_date, changelog, status, uploaded_by, approved_by, verified_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $docCode,
            $title,
            $category,
            $audience,
            $version,
            $fileName,
            $fileHash,
            $pageCount,
            $effectiveDate ?: date('Y-m-d'),
            $changelog !== '' ? $changelog : 'Pembaruan naskah resmi pondok.',
            $status,
            (int) $user['id'],
            $isLurah ? (int) $user['id'] : null,
            $isLurah ? date('Y-m-d H:i:s') : null,
        ]);
        $newDocId = (int) $pdo->lastInsertId();

        if ($excerpt !== '') {
            $secStmt = $pdo->prepare("INSERT INTO document_sections (document_id, chapter_ref, section_title, keywords, content_excerpt, full_text) VALUES (?, ?, ?, ?, ?, ?)");
            $secStmt->execute([
                $newDocId,
                $chapterRef,
                $title,
                $keywords !== '' ? $keywords : mb_strtolower($title . ' ' . $category),
                $excerpt,
                $excerpt,
            ]);
        } elseif ($isLurah && $fileName !== null) {
            CorpusSyncService::syncAll((int) $user['id']);
        }

        Auth::audit(
            (int) $user['id'],
            $isLurah ? 'PUBLISH_DOCUMENT' : 'SUBMIT_SOP_DRAFT',
            'document',
            (string) $newDocId,
            $isLurah ? 'success' : 'warning',
            sprintf('%s mengunggah %s v%s (%s).', $user['name'], $title, $version, $isLurah ? 'Langsung Aktif' : 'Menunggu Pengesahan Lurah')
        );

        Auth::flash(
            $isLurah ? 'Dokumen Diaktifkan' : 'Draf Diajukan ke Lurah',
            $isLurah ? "{$title} v{$version} kini menjadi rujukan aktif AIKA." : "{$title} v{$version} menunggu pengesahan Ust. Mansur (Lurah Pondok)."
        );
        redirect('/documents');
    }

    public function approve(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'lurah') {
            Auth::flash('Kewenangan Lurah Diperlukan', 'Hanya Lurah Pondok (Ust. Mansur) yang berhak mengesahkan dokumen menjadi aktif.', 'error');
            redirect('/documents');
        }

        $docId = (int) ($_POST['document_id'] ?? 0);
        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM knowledge_documents WHERE id = ? LIMIT 1');
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::flash('Dokumen Tidak Ditemukan', '', 'error');
            redirect('/documents');
        }

        // Auto-archive older active versions with same code or similar title prefix
        $arch = $pdo->prepare("UPDATE knowledge_documents SET status = 'archived', expiry_date = CURDATE() WHERE id != ? AND (doc_code = ? OR title = ?) AND status = 'active'");
        $arch->execute([$docId, $doc['doc_code'], $doc['title']]);

        $upd = $pdo->prepare("UPDATE knowledge_documents SET status = 'active', approved_by = ?, verified_at = NOW() WHERE id = ?");
        $upd->execute([(int) $user['id'], $docId]);

        CorpusSyncService::syncAll((int) $user['id']);

        Auth::audit(
            (int) $user['id'],
            'APPROVE_DOCUMENT',
            'document',
            (string) $docId,
            'success',
            sprintf('%s mengesahkan %s v%s menjadi rujukan aktif AIKA. Versi sebelumnya otomatis diarsipkan.', $user['name'], $doc['title'], $doc['version'])
        );

        Auth::flash('Dokumen Disahkan & Diaktifkan', $doc['title'] . ' v' . $doc['version'] . ' kini digunakan langsung oleh Chatbot Santri.');
        redirect('/documents');
    }

    public function archive(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if (!in_array($user['role'], ['lurah', 'sekretaris'], true)) {
            Auth::flash('Akses Ditolak', 'Anda tidak memiliki hak mengarsipkan dokumen.', 'error');
            redirect('/documents');
        }

        $docId = (int) ($_POST['document_id'] ?? 0);
        $pdo = db();
        $stmt = $pdo->prepare("UPDATE knowledge_documents SET status = 'archived', expiry_date = CURDATE() WHERE id = ?");
        $stmt->execute([$docId]);
        $pdo->prepare('DELETE FROM document_sections WHERE document_id = ?')->execute([$docId]);

        Auth::audit((int) $user['id'], 'ARCHIVE_DOCUMENT', 'document', (string) $docId, 'warning', $user['name'] . ' menonaktifkan dokumen ID #' . $docId . ' ke arsip.');
        Auth::flash('Dokumen Diarsipkan', 'Dokumen telah dinonaktifkan dari indeks jawaban AIKA.', 'info');
        redirect('/documents');
    }

    public function syncCorpus(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        $res = CorpusSyncService::syncAll((int) $user['id']);

        $msg = sprintf(
            '%d dokumen aktif terindeks (%d bagian teks), %d dokumen baru didaftarkan, %d pending dilewati, %d arsip dinonaktifkan.',
            $res['indexed_docs'],
            $res['indexed_sections'],
            $res['registered_new'],
            $res['skipped_pending'],
            $res['skipped_archived']
        );

        $statusType = empty($res['errors']) ? 'success' : 'warning';
        if (!empty($res['errors'])) {
            $msg .= ' Catatan: ' . implode('; ', array_slice($res['errors'], 0, 2));
        }

        Auth::audit((int) $user['id'], 'SYNC_CORPUS', 'corpus', (string) $res['indexed_docs'], $statusType, $user['name'] . ': ' . $msg);
        Auth::flash('Korpus AIKA Sinkron', $msg, $statusType === 'warning' ? 'info' : 'success');
        redirect('/documents');
    }

    public function download(): void
    {
        Auth::requireAuth();
        $docId = (int) ($_GET['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM knowledge_documents WHERE id = ? LIMIT 1');
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            http_response_code(404);
            die('Dokumen tidak ditemukan.');
        }

        $fileName = !empty($doc['file_path']) ? basename((string) $doc['file_path']) : ('dokumen_' . $docId . '.pdf');
        $fullPath = CorpusSyncService::resolvePdfPath($fileName) ?? (STORAGE_CORPUS_DIR . DIRECTORY_SEPARATOR . $fileName);

        if (!is_file($fullPath)) {
            // Generate PDF on the fly if user added a record without PDF upload
            require_once APP_ROOT . '/database/generate_sample_pdfs.php';
        }

        if (is_file($fullPath)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $fileName . '"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }

        http_response_code(404);
        die('Berkas PDF tidak tersedia.');
    }
}
