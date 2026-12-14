<?php
$status = $status ?? 'default';
$label = $label ?? $status;

$styles = [
    'Lunas' => ['bg' => 'bg-success-50 text-success-600', 'dot' => 'bg-success-600'],
    'active' => ['bg' => 'bg-success-50 text-success-600', 'dot' => 'bg-success-600'],
    'indexed' => ['bg' => 'bg-success-50 text-success-600', 'dot' => 'bg-success-600'],
    'verified' => ['bg' => 'bg-success-50 text-success-600', 'dot' => 'bg-success-600'],
    'resolved' => ['bg' => 'bg-success-50 text-success-600', 'dot' => 'bg-success-600'],
    'Belum Bayar' => ['bg' => 'bg-warning-50 text-warning-600', 'dot' => 'bg-warning-600'],
    'pending_approval' => ['bg' => 'bg-warning-50 text-warning-600', 'dot' => 'bg-warning-600'],
    'review' => ['bg' => 'bg-warning-50 text-warning-600', 'dot' => 'bg-warning-600'],
    'open' => ['bg' => 'bg-warning-50 text-warning-600', 'dot' => 'bg-warning-600'],
    'in_review' => ['bg' => 'bg-info-50 text-info-600', 'dot' => 'bg-info-600'],
    'Menunggak' => ['bg' => 'bg-critical-50 text-critical-600', 'dot' => 'bg-critical-600'],
    'Data Tidak Lengkap' => ['bg' => 'bg-critical-50 text-critical-600', 'dot' => 'bg-critical-600'],
    'archived' => ['bg' => 'bg-surface-muted text-text-muted', 'dot' => 'bg-outline-variant'],
    'closed' => ['bg' => 'bg-surface-muted text-text-muted', 'dot' => 'bg-outline-variant'],
];
$st = $styles[$status] ?? ['bg' => 'bg-surface-muted text-text-muted', 'dot' => 'bg-outline'];
?>
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-caption text-caption font-semibold <?= $st['bg'] ?>">
    <span class="w-1.5 h-1.5 rounded-full <?= $st['dot'] ?>"></span>
    <span><?= e($label) ?></span>
</span>
