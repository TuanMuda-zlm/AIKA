<?php
$requiredRole = $requiredRole ?? 'Bendahara Pondok (Ust. Hanif)';
$currentRoleLabel = $currentRoleLabel ?? 'Pengurus';
$title = $title ?? 'Akses Data Terbatas (Role-Partitioned Privacy)';
$message = $message ?? 'Anda tidak memiliki kewenangan untuk membuka modul ini demi menjaga adab dan kerahasiaan data pesantren.';
$backUrl = $backUrl ?? url('/dashboard');
?>
<div class="bg-surface-pure rounded-2xl p-space-xl shadow-md max-w-2xl mx-auto my-space-xl text-center flex flex-col items-center gap-space-md border border-surface-border">
    <div class="w-16 h-16 rounded-2xl bg-critical-50 text-critical-600 flex items-center justify-center shadow-sm">
        <span class="material-symbols-outlined text-[34px]">lock</span>
    </div>
    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-critical-50 text-critical-600 font-label-code text-label-code font-bold">
        <span>HTTP 403 • HAK AKSES TERKUNCI</span>
    </div>
    <h2 class="font-headline-md text-headline-md text-primary-900"><?= e($title) ?></h2>
    <p class="font-body-default text-body-default text-text-muted max-w-lg leading-relaxed">
        <?= e($message) ?>
    </p>
    <div class="w-full max-w-md bg-surface-muted rounded-xl p-space-md text-left flex flex-col gap-1.5">
        <div class="flex items-center justify-between font-caption text-caption">
            <span class="text-text-muted">Peran Anda Saat Ini:</span>
            <span class="font-semibold text-text-dominant"><?= e($currentRoleLabel) ?></span>
        </div>
        <div class="flex items-center justify-between font-caption text-caption">
            <span class="text-text-muted">Otoritas Diperlukan:</span>
            <span class="font-semibold text-accent-gold-700"><?= e($requiredRole) ?></span>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-center gap-space-sm pt-2">
        <a href="<?= e($backUrl) ?>" class="inline-flex items-center gap-1.5 px-space-lg py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm transition-colors">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            <span>Kembali ke Overview</span>
        </a>
    </div>
</div>
