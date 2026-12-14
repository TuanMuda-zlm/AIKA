<?php
$bannerBadge = $badge ?? '[MODE SIMULASI PROTOTIPE]';
$bannerTitle = $title ?? 'Lingkungan Uji Internal AIKA Al Barokah';
$bannerDesc = $desc ?? 'Seluruh notifikasi santri dan simulasi pengingat tersimpan pada database lokal Laragon dan tidak mengirimkan pesan WhatsApp nyata.';
$bannerRight = $rightText ?? '';
?>
<div class="rounded-xl bg-accent-gold-100 p-space-md shadow-sm">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-sm">
        <div class="flex items-start gap-space-sm">
            <div class="w-8 h-8 rounded-lg bg-accent-gold-500/20 flex items-center justify-center text-accent-gold-700 shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[20px]">science</span>
            </div>
            <div class="flex flex-col">
                <div class="flex items-center gap-space-xs flex-wrap">
                    <span class="font-label-code text-label-code font-bold uppercase tracking-wider text-accent-gold-700 bg-surface-pure/80 px-2 py-0.5 rounded"><?= e($bannerBadge) ?></span>
                    <span class="font-body-strong text-body-strong text-text-dominant"><?= e($bannerTitle) ?></span>
                </div>
                <p class="font-caption text-caption text-accent-gold-700 mt-0.5 leading-snug"><?= $bannerDesc ?></p>
            </div>
        </div>
        <?php if (!empty($bannerRight)): ?>
            <div class="flex items-center gap-space-xs self-start lg:self-auto bg-surface-pure/80 px-space-sm py-1.5 rounded-lg shrink-0">
                <span class="w-2 h-2 rounded-full bg-success-600 animate-pulse"></span>
                <span class="font-caption text-caption font-semibold text-text-dominant"><?= e($bannerRight) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
