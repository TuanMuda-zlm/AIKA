<?php
$docId = (int) ($docId ?? 0);
$docTitle = $docTitle ?? 'Dokumen Resmi Al Barokah';
$chapterRef = $chapterRef ?? 'Pasal Terverifikasi';
$excerpt = $excerpt ?? '';
$version = $version ?? '1.0';
$effectiveDate = $effectiveDate ?? null;
$approverName = $approverName ?? 'Ust. Mansur';
?>
<div class="rounded-xl bg-primary-50/70 p-space-sm flex flex-col gap-2 border border-primary-100" aria-label="Rujukan resmi: <?= e($docTitle . ' ' . $chapterRef) ?>">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-outlined text-primary-700 text-[18px]">verified</span>
            <span class="font-caption text-micro uppercase tracking-wider text-primary-700 font-semibold">Rujukan Terverifikasi</span>
        </div>
        <span class="font-label-code text-micro px-2 py-0.5 rounded-full bg-surface-pure text-primary-700 shadow-sm font-semibold">Versi Aktif v<?= e($version) ?></span>
    </div>
    <div class="flex flex-col gap-0.5">
        <h4 class="font-body-strong text-caption text-primary-900"><?= e($docTitle) ?></h4>
        <p class="font-body-default text-caption text-text-dominant">
            <?= e($chapterRef) ?>: <span class="italic text-text-muted">"<?= e($excerpt) ?>"</span>
        </p>
    </div>
    <div class="flex items-center justify-between gap-2 pt-1 border-t border-primary-100">
        <span class="font-label-code text-micro text-text-muted">Berlaku: <?= e(tgl_indo($effectiveDate)) ?> (<?= e($approverName) ?>)</span>
        <?php if ($docId > 0): ?>
            <a class="inline-flex items-center gap-1 font-body-strong text-micro text-primary-700 hover:text-primary-600 transition-colors" href="<?= url('/documents/download?id=' . $docId) ?>" target="_blank">
                <span>Buka PDF</span>
                <span class="material-symbols-outlined text-[13px]">open_in_new</span>
            </a>
        <?php endif; ?>
    </div>
</div>
