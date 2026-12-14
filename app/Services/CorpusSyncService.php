<?php
declare(strict_types=1);

class CorpusSyncService
{
    private const STOP_WORDS = [
        'yang', 'dan', 'atau', 'untuk', 'jika', 'bila', 'kapan', 'bagaimana', 'apakah',
        'boleh', 'cara', 'ada', 'dari', 'ke', 'di', 'ini', 'itu', 'saya', 'kami',
        'ustadz', 'pondok', 'pesantren', 'al', 'barokah', 'tolong', 'mohon', 'info',
        'tanya', 'apa', 'saja', 'dengan', 'pada', 'oleh', 'dalam', 'tidak', 'akan',
        'adalah', 'sebagai', 'bagi', 'serta', 'agar', 'setiap', 'semua', 'lain',
        'harus', 'wajib', 'dapat', 'bisa', 'telah', 'sudah', 'belum', 'atau', 'hal',
        'halaman', 'nomor', 'pasal', 'ayat', 'bab', 'lampiran', 'bagian', 'tahun',
    ];

    /**
     * Synchronize all PDFs from storage/corpus and storage/arsip_simulasi_ai into database.
     *
     * Rules enforced:
     * - active: extracted and indexed into document_sections
     * - pending_approval: NOT indexed (existing sections removed if any)
     * - archived: NOT used as active source (existing sections removed if any)
     */
    public static function syncAll(?int $actorUserId = null): array
    {
        $pdo = db();
        $summary = [
            'registered_new' => 0,
            'indexed_docs' => 0,
            'indexed_sections' => 0,
            'skipped_pending' => 0,
            'skipped_archived' => 0,
            'missing_files' => [],
            'errors' => [],
        ];

        // 1. Ensure all PDFs in storage/corpus are registered in knowledge_documents (as active)
        $summary['registered_new'] = self::registerCorpusPdfs($pdo, $actorUserId);

        // 2. Enforce status rules: remove any sections belonging to non-active documents
        $pdo->exec("
            DELETE ds FROM document_sections ds
            INNER JOIN knowledge_documents kd ON ds.document_id = kd.id
            WHERE kd.status IN ('pending_approval', 'archived')
        ");

        $docs = $pdo->query('SELECT * FROM knowledge_documents ORDER BY id ASC')->fetchAll();

        $activeDocsWithFiles = [];
        foreach ($docs as $doc) {
            if ($doc['status'] === 'pending_approval') {
                $summary['skipped_pending']++;
                continue;
            }
            if ($doc['status'] === 'archived') {
                $summary['skipped_archived']++;
                continue;
            }
            if ($doc['status'] !== 'active') {
                continue;
            }

            $pdfPath = self::resolvePdfPath((string) ($doc['file_path'] ?? ''));
            if ($pdfPath === null) {
                $summary['missing_files'][] = $doc['title'] . ' (' . ($doc['file_path'] ?? 'tanpa file') . ')';
                continue;
            }

            $activeDocsWithFiles[] = [
                'doc' => $doc,
                'path' => $pdfPath,
            ];
        }

        if (empty($activeDocsWithFiles)) {
            return $summary;
        }

        // 3. Batch-extract all active PDFs via Node pdf-parse
        $paths = array_column($activeDocsWithFiles, 'path');
        $extractedList = self::extractPdfsWithNode($paths);

        $byPath = [];
        foreach ($extractedList as $item) {
            if (!empty($item['path'])) {
                $byPath[strtolower(str_replace('\\', '/', $item['path']))] = $item;
            }
        }

        $updDoc = $pdo->prepare('UPDATE knowledge_documents SET page_count = ?, file_hash = ? WHERE id = ?');
        $delSec = $pdo->prepare('DELETE FROM document_sections WHERE document_id = ?');
        $insSec = $pdo->prepare('
            INSERT INTO document_sections (document_id, chapter_ref, section_title, keywords, content_excerpt, full_text)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($activeDocsWithFiles as $entry) {
            $doc = $entry['doc'];
            $normPath = strtolower(str_replace('\\', '/', $entry['path']));
            $extracted = $byPath[$normPath] ?? null;

            if (!$extracted || empty($extracted['ok'])) {
                $summary['errors'][] = ($doc['file_path'] ?? $doc['title']) . ': ' . ($extracted['error'] ?? 'Gagal mengekstrak PDF');
                continue;
            }

            $pages = $extracted['pages'] ?? [];
            if (empty($pages) && !empty($extracted['text'])) {
                $pages = [['page' => 1, 'text' => (string) $extracted['text']]];
            }

            $sections = self::buildSectionsFromPages($doc, $pages);
            if (empty($sections)) {
                $summary['errors'][] = ($doc['file_path'] ?? $doc['title']) . ': Teks PDF kosong.';
                continue;
            }

            $pdo->beginTransaction();
            try {
                $fileHash = hash_file('sha256', $entry['path']) ?: (string) $doc['file_hash'];
                $totalPages = max(1, (int) ($extracted['totalPages'] ?? count($pages)));
                $updDoc->execute([$totalPages, $fileHash, (int) $doc['id']]);

                $delSec->execute([(int) $doc['id']]);
                foreach ($sections as $sec) {
                    $insSec->execute([
                        (int) $doc['id'],
                        $sec['chapter_ref'],
                        $sec['section_title'],
                        $sec['keywords'],
                        $sec['content_excerpt'],
                        $sec['full_text'],
                    ]);
                    $summary['indexed_sections']++;
                }

                $pdo->commit();
                $summary['indexed_docs']++;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $summary['errors'][] = $doc['title'] . ': ' . $e->getMessage();
            }
        }

        return $summary;
    }

    private static function registerCorpusPdfs(PDO $pdo, ?int $actorUserId): int
    {
        if (!is_dir(STORAGE_CORPUS_DIR)) {
            return 0;
        }

        $files = glob(STORAGE_CORPUS_DIR . DIRECTORY_SEPARATOR . '*.pdf') ?: [];
        if (empty($files)) {
            return 0;
        }

        $existingRows = $pdo->query('SELECT file_path, file_hash FROM knowledge_documents')->fetchAll();
        $existingFiles = [];
        $existingHashes = [];
        foreach ($existingRows as $r) {
            if (!empty($r['file_path'])) {
                $existingFiles[strtolower(basename((string) $r['file_path']))] = true;
            }
            if (!empty($r['file_hash'])) {
                $existingHashes[strtolower((string) $r['file_hash'])] = true;
            }
        }

        $approverId = $actorUserId;
        if ($approverId === null) {
            $lurahId = $pdo->query("SELECT id FROM users WHERE role = 'lurah' LIMIT 1")->fetchColumn();
            $approverId = $lurahId ? (int) $lurahId : null;
        }

        $ins = $pdo->prepare("
            INSERT INTO knowledge_documents
                (doc_code, title, category, audience, version, file_path, file_hash, page_count, effective_date, changelog, status, uploaded_by, approved_by, verified_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, NOW())
        ");

        $added = 0;
        foreach ($files as $fullPath) {
            $baseName = basename($fullPath);
            $hash = hash_file('sha256', $fullPath) ?: hash('sha256', $baseName);

            if (isset($existingFiles[strtolower($baseName)]) || isset($existingHashes[strtolower($hash)])) {
                continue;
            }

            $meta = self::inferMetadataFromFilename($baseName);
            $ins->execute([
                $meta['doc_code'],
                $meta['title'],
                $meta['category'],
                'Santri Putra & Putri',
                $meta['version'],
                $baseName,
                $hash,
                1,
                date('Y-m-d'),
                'Sinkronisasi otomatis PDF dari folder storage/corpus.',
                $approverId,
                $approverId,
            ]);

            $existingFiles[strtolower($baseName)] = true;
            $existingHashes[strtolower($hash)] = true;
            $added++;
        }

        return $added;
    }

    private static function inferMetadataFromFilename(string $fileName): array
    {
        $stem = pathinfo($fileName, PATHINFO_FILENAME);
        $cleanTitle = trim((string) preg_replace('/[_\-]+/', ' ', $stem));
        $lower = mb_strtolower($cleanTitle);

        $category = 'SOP & Tata Tertib';
        if (str_contains($lower, 'jadwal') || str_contains($lower, 'piket') || str_contains($lower, 'taklim')) {
            $category = 'Jadwal & Piket';
        } elseif (str_contains($lower, 'kode etik') || str_contains($lower, 'disiplin') || str_contains($lower, 'keamanan')) {
            $category = 'Kode Etik & Keamanan';
        } elseif (str_contains($lower, 'syahriah') || str_contains($lower, 'keuangan')) {
            $category = 'Keuangan & Syahriah';
        } elseif (str_contains($lower, 'pengetahuan') || str_contains($lower, 'profil')) {
            $category = 'Pengetahuan Pondok';
        }

        $version = '1.0';
        if (preg_match('/v(\d+(?:\.\d+)?)/i', $stem, $m)) {
            $version = $m[1];
        } elseif (preg_match('/(20\d{2})/', $stem, $m)) {
            $version = $m[1];
        }

        $codeSlug = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', substr($stem, 0, 6)));
        $docCode = 'CRP-' . ($codeSlug ?: 'DOC') . '-' . substr(md5($fileName), 0, 4);

        return [
            'title' => ucwords(strtolower($cleanTitle)),
            'category' => $category,
            'version' => $version,
            'doc_code' => $docCode,
        ];
    }

    public static function resolvePdfPath(string $filePath): ?string
    {
        $fileName = basename(trim($filePath));
        if ($fileName === '') {
            return null;
        }

        $candidate = STORAGE_CORPUS_DIR . DIRECTORY_SEPARATOR . $fileName;
        return is_file($candidate) ? $candidate : null;
    }

    private static function findNodeBinary(): string
    {
        $candidates = [
            'C:\\Program Files\\nodejs\\node.exe',
            'C:\\Program Files (x86)\\nodejs\\node.exe',
        ];
        foreach ($candidates as $bin) {
            if (is_file($bin)) {
                return $bin;
            }
        }
        return 'node';
    }

    private static function extractPdfsWithNode(array $pdfPaths): array
    {
        $nodeBin = self::findNodeBinary();
        $script = APP_ROOT . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'extract-pdf-json.mjs';

        if (!is_file($script)) {
            throw new RuntimeException('Script ekstraktor PDF tidak ditemukan: ' . $script);
        }

        $cmd = array_merge([$nodeBin, $script], $pdfPaths);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes, APP_ROOT);
        if (!is_resource($process)) {
            throw new RuntimeException('Gagal menjalankan proses Node.js untuk ekstraksi PDF.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 && trim((string) $stdout) === '') {
            throw new RuntimeException('Node.js gagal membaca PDF: ' . trim((string) $stderr));
        }

        $decoded = json_decode((string) $stdout, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output ekstraksi PDF tidak valid: ' . substr((string) $stdout, 0, 200));
        }

        // Single-file invocation returns an associative array with 'ok'; normalize to list
        if (array_key_exists('ok', $decoded)) {
            return [$decoded];
        }

        return $decoded;
    }

    private static function buildSectionsFromPages(array $doc, array $pages): array
    {
        $sections = [];
        $docTitle = (string) ($doc['title'] ?? 'Dokumen');
        $docCategory = (string) ($doc['category'] ?? '');

        foreach ($pages as $pageItem) {
            $pageNum = (int) ($pageItem['page'] ?? 1);
            $rawText = trim((string) ($pageItem['text'] ?? ''));
            if ($rawText === '') {
                continue;
            }

            // Normalize whitespace per line while keeping line breaks
            $lines = array_values(array_filter(
                array_map(static fn(string $l): string => trim((string) preg_replace('/\s+/', ' ', $l)), preg_split('/\R/', $rawText) ?: []),
                static fn(string $l): bool => $l !== '' && !preg_match('/^--\s*\d+\s+of\s+\d+\s*--$/i', $l)
            ));

            if (empty($lines)) {
                continue;
            }

            $cleanPageText = implode("\n", $lines);
            $chunks = self::splitIntoChunks($cleanPageText, 1200);

            foreach ($chunks as $idx => $chunkText) {
                $partSuffix = count($chunks) > 1 ? ' (Bag. ' . ($idx + 1) . ')' : '';
                $chapterRef = 'Halaman ' . $pageNum . $partSuffix;
                if (preg_match('/\b(BAB\s+[IVXLC]+(?:\s+[^\n]{0,40})?|PASAL\s+\d+(?:\s+Ayat\s+\d+)?)/i', $chunkText, $m)) {
                    $chapterRef = trim($m[1]) . ' (Hal. ' . $pageNum . $partSuffix . ')';
                }

                $firstLine = strtok($chunkText, "\n") ?: $docTitle;
                $sectionTitle = mb_substr($docTitle . ' — ' . $firstLine, 0, 195);

                $keywords = self::extractKeywords($docTitle . ' ' . $docCategory . ' ' . $chunkText);
                $excerpt = mb_strlen($chunkText) > 950
                    ? mb_substr($chunkText, 0, 947) . '...'
                    : $chunkText;

                $sections[] = [
                    'chapter_ref' => mb_substr($chapterRef, 0, 145),
                    'section_title' => $sectionTitle,
                    'keywords' => $keywords,
                    'content_excerpt' => $excerpt,
                    'full_text' => $chunkText,
                ];
            }
        }

        return $sections;
    }

    private static function splitIntoChunks(string $text, int $maxLen): array
    {
        if (mb_strlen($text) <= $maxLen) {
            return [$text];
        }

        $lines = explode("\n", $text);
        $chunks = [];
        $current = '';

        foreach ($lines as $line) {
            $candidate = $current === '' ? $line : ($current . "\n" . $line);
            if (mb_strlen($candidate) > $maxLen && $current !== '') {
                $chunks[] = $current;
                $current = $line;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private static function extractKeywords(string $text): string
    {
        $lower = mb_strtolower($text);
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;
        $words = preg_split('/\s+/', trim($clean)) ?: [];

        $freq = [];
        foreach ($words as $w) {
            if (mb_strlen($w) < 3 || in_array($w, self::STOP_WORDS, true)) {
                continue;
            }
            $freq[$w] = ($freq[$w] ?? 0) + 1;
        }

        arsort($freq);
        $top = array_slice(array_keys($freq), 0, 35);
        return implode(' ', $top);
    }
}
