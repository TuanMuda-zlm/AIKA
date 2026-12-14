<div id="aika-toast-container" class="fixed bottom-5 right-5 z-[90] flex flex-col gap-2 pointer-events-none"></div>
<?php $flashes = Auth::pullFlashes(); ?>
<?php if (!empty($flashes)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    <?php foreach ($flashes as $fl): ?>
    window.AIKA && window.AIKA.showToast(
        <?= json_encode((string) $fl['title']) ?>,
        <?= json_encode((string) ($fl['desc'] ?? '')) ?>,
        <?= json_encode((string) ($fl['type'] ?? 'success')) ?>
    );
    <?php endforeach; ?>
});
</script>
<?php endif; ?>
