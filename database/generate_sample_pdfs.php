<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

if (!is_dir(STORAGE_CORPUS_DIR)) {
    mkdir(STORAGE_CORPUS_DIR, 0775, true);
}

/**
 * Build a minimal valid single-page PDF containing readable text lines.
 */
function build_simple_pdf(string $title, array $lines): string
{
    $clean = static function (string $s): string {
        $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    };

    $streamLines = [
        'BT',
        '/F1 15 Tf',
        '50 780 Td',
        '(' . $clean('PONDOK PESANTREN AL BAROKAH - AIKA RESMI') . ') Tj',
        '0 -24 Td',
        '/F1 13 Tf',
        '(' . $clean($title) . ') Tj',
        '0 -18 Td',
        '/F1 10 Tf',
    ];

    foreach ($lines as $line) {
        foreach (str_split($line, 86) as $chunk) {
            $streamLines[] = '0 -15 Td';
            $streamLines[] = '(' . $clean($chunk) . ') Tj';
        }
        $streamLines[] = '0 -6 Td';
    }
    $streamLines[] = 'ET';
    $content = implode("\n", $streamLines);

    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream\nendobj\n";
    $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

    return $pdf;
}

$pdo = db();
$docs = $pdo->query('SELECT * FROM knowledge_documents')->fetchAll();

foreach ($docs as $doc) {
    if (empty($doc['file_path'])) {
        continue;
    }
    $target = STORAGE_CORPUS_DIR . DIRECTORY_SEPARATOR . basename((string) $doc['file_path']);
    $stmt = $pdo->prepare('SELECT chapter_ref, section_title, full_text FROM document_sections WHERE document_id = ?');
    $stmt->execute([$doc['id']]);
    $sections = $stmt->fetchAll();

    $lines = [
        'Kode Dokumen : ' . $doc['doc_code'] . ' | Versi: v' . $doc['version'],
        'Kategori     : ' . $doc['category'] . ' | Lingkup: ' . $doc['audience'],
        'Status       : ' . strtoupper((string) $doc['status']) . ' | Efektif: ' . ($doc['effective_date'] ?? '-'),
        '------------------------------------------------------------------------------------',
        'Ringkasan Perubahan: ' . ($doc['changelog'] ?? '-'),
        '------------------------------------------------------------------------------------',
    ];
    foreach ($sections as $sec) {
        $lines[] = $sec['chapter_ref'] . ' - ' . $sec['section_title'];
        $lines[] = $sec['full_text'];
    }
    if (empty($sections)) {
        $lines[] = 'Dokumen resmi Pondok Pesantren Al Barokah Yogyakarta (Mode Simulasi AIKA).';
    }

    file_put_contents($target, build_simple_pdf((string) $doc['title'], $lines));
}

echo "Generated " . count($docs) . " sample PDF files in " . STORAGE_CORPUS_DIR . PHP_EOL;
