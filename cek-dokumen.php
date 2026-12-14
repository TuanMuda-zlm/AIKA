<?php
require __DIR__ . '/config/database.php';

try {
    $pdo = db();

    $sql = "SELECT
                kd.id,
                kd.title,
                kd.status,
                kd.file_path,
                COUNT(ds.id) AS jumlah_bagian
            FROM knowledge_documents kd
            LEFT JOIN document_sections ds
                ON ds.document_id = kd.id
            GROUP BY kd.id
            ORDER BY kd.id";

    $rows = $pdo->query($sql)->fetchAll();

    foreach ($rows as $r) {
        echo "ID: " . $r['id']
            . " | " . $r['title']
            . " | Status: " . $r['status']
            . " | Bagian: " . $r['jumlah_bagian']
            . PHP_EOL;
    }

    echo PHP_EOL . "TOTAL DOKUMEN: " . count($rows) . PHP_EOL;

} catch (Throwable $e) {
    echo "Gagal: " . $e->getMessage() . PHP_EOL;
}
