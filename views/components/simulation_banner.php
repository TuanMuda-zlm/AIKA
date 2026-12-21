<?php
$bannerBadge = $badge ?? 'STATUS SISTEM';
$bannerTitle = $title ?? 'Portal Informasi AIKA Al Barokah';
$bannerDesc = $desc ?? 'Seluruh data tersimpan pada database operasional Pondok Pesantren Al-Barokah.';
$bannerRight = $rightText ?? '';
?>
<div class="rounded-xl bg-primary-50 border border-primary-100 p-space-md shadow-sm">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-sm">
        <div class="flex items-start gap-space-sm">
            <div class="w-8 h-8 rounded-lg bg-primary-100 flex items-center justify-center text-primary-700 shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[20px]">verified_user</span>
            </div>
            <div class="flex flex-col">
                <div class="flex items-center gap-space-xs flex-wrap">
                    <span class="font-label-code text-micro font-bold uppercase tracking-wider text-primary-700 bg-surface-pure px-2 py-0.5 rounded border border-primary-100"><?= e($bannerBadge) ?></span>
                    <span class="font-body-strong text-body-strong text-primary-900"><?= e($bannerTitle) ?></span>
                </div>
                <p class="font-caption text-caption text-text-muted mt-0.5 leading-snug"><?= $bannerDesc ?></p>
            </div>
        </div>
        <?php if (!empty($bannerRight)): ?>
            <div class="flex items-center gap-space-xs self-start lg:self-auto bg-surface-pure px-space-sm py-1.5 rounded-lg border border-surface-border shrink-0">
                <span class="w-2 h-2 rounded-full bg-success-600"></span>
                <span class="font-caption text-caption font-semibold text-text-dominant"><?= e($bannerRight) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
