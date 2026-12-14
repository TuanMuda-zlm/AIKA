<?php
$user = $currentUser ?? Auth::user();
$activeNav = $activeNav ?? 'overview';
$breadcrumbs = $breadcrumbs ?? ['AIKA Portal', 'Overview Pengurus'];
$openEscCount = 0;
try {
    $openEscCount = (int) db()->query("SELECT COUNT(*) FROM escalation_tickets WHERE status IN ('open', 'in_review')")->fetchColumn();
} catch (Throwable $e) {
    $openEscCount = 0;
}

$navItems = [
    ['key' => 'overview', 'label' => 'Overview', 'icon' => 'grid_view', 'href' => url('/dashboard'), 'badge' => null],
    ['key' => 'documents', 'label' => 'Dokumen & SOP', 'icon' => 'menu_book', 'href' => url('/documents'), 'badge' => null],
    ['key' => 'schedules', 'label' => 'Jadwal & Piket', 'icon' => 'calendar_month', 'href' => url('/schedules'), 'badge' => null],
    ['key' => 'billing', 'label' => 'Syahriah & Tagihan', 'icon' => 'payments', 'href' => url('/billing'), 'badge' => 'Bendahara', 'badgeClass' => 'bg-secondary-fixed text-on-secondary-fixed-variant'],
    ['key' => 'escalations', 'label' => 'Eskalasi Pertanyaan', 'icon' => 'forum', 'href' => url('/escalations'), 'badge' => $openEscCount > 0 ? (string) $openEscCount : null, 'badgeClass' => 'bg-warning-600 text-on-error font-label-code font-bold'],
    ['key' => 'rbac', 'label' => 'Hak Akses', 'icon' => 'admin_panel_settings', 'href' => url('/rbac'), 'badge' => null],
];

$roleLabelMap = [
    'lurah' => 'Lurah Pondok',
    'sekretaris' => 'Sekretaris',
    'bendahara' => 'Bendahara',
    'santri' => 'Santri',
];
$roleTitle = $roleLabelMap[$user['role']] ?? ucfirst((string) $user['role']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php component('tailwind_head', ['pageTitle' => $pageTitle ?? 'Dashboard Pengurus']); ?>
</head>
<body class="bg-surface-muted font-body-default text-text-dominant min-h-screen">
    <!-- Mobile Sidebar Backdrop -->
    <div id="mobile-sidebar-backdrop" class="hidden fixed inset-0 bg-text-dominant/40 backdrop-blur-xs z-40 lg:hidden" onclick="AIKA.toggleMobileSidebar(false)"></div>

    <!-- Left Sidebar (Fixed 260px on Desktop, Slide-in Drawer on Mobile/Tablet) -->
    <aside id="mobile-sidebar-drawer" class="fixed left-0 top-0 h-screen w-[260px] bg-primary-900 z-50 flex flex-col justify-between shadow-[0_1px_8px_rgba(0,0,0,0.08)] -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="flex flex-col overflow-y-auto no-scrollbar">
            <!-- Brand Header -->
            <div class="p-space-lg flex items-start justify-between gap-space-sm">
                <a href="<?= url('/dashboard') ?>" class="flex items-start gap-space-sm">
                    <div class="w-10 h-10 rounded-lg bg-primary-700 flex items-center justify-center text-primary-fixed shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[24px]">mosque</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-headline-sm text-headline-sm text-surface-pure tracking-tight leading-tight">AIKA</span>
                        <span class="font-caption text-caption text-primary-fixed-dim leading-none mt-1">Al Barokah</span>
                        <span class="font-micro text-micro uppercase tracking-wider text-surface-muted/60 mt-1">Portal Pengurus Resmi</span>
                    </div>
                </a>
                <button type="button" class="lg:hidden text-primary-100 hover:text-surface-pure p-1" onclick="AIKA.toggleMobileSidebar(false)">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Active Role Monitor Card -->
            <div class="mx-space-md mb-space-md p-space-sm rounded-lg bg-primary-700/50 flex flex-col gap-1">
                <div class="flex items-center gap-space-xs">
                    <span class="w-2 h-2 rounded-full bg-secondary-fixed-dim"></span>
                    <span class="font-caption text-caption text-secondary-fixed font-medium">Monitor Multi-Peran</span>
                </div>
                <span class="font-caption text-caption text-surface-pure font-body-strong truncate"><?= e($user['name']) ?> — <?= e($user['sub_role_label']) ?></span>
            </div>

            <!-- Navigation Menu -->
            <nav class="flex flex-col gap-1 px-space-sm" aria-label="Menu Utama Pengurus">
                <?php foreach ($navItems as $item): ?>
                    <?php $isActive = $activeNav === $item['key']; ?>
                    <a <?= $isActive ? 'aria-current="page"' : '' ?>
                       href="<?= e($item['href']) ?>"
                       class="flex items-center justify-between px-space-md py-space-sm rounded-lg transition-colors <?= $isActive ? 'bg-primary-container text-on-primary font-body-strong' : 'text-primary-100 hover:bg-primary-container hover:text-on-primary' ?>">
                        <div class="flex items-center gap-space-sm">
                            <span class="material-symbols-outlined text-[20px]"><?= e($item['icon']) ?></span>
                            <span class="font-body-default text-body-default"><?= e($item['label']) ?></span>
                        </div>
                        <?php if (!empty($item['badge'])): ?>
                            <span class="font-micro text-micro px-space-xs py-0.5 rounded-full leading-none <?= e($item['badgeClass']) ?>"><?= e($item['badge']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- Bottom Footer & Santri Preview Switch -->
        <div class="p-space-md flex flex-col gap-2">
            <form method="POST" action="<?= url('/switch-role') ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="target_role" value="santri"/>
                <button type="submit" class="w-full px-space-sm py-2 rounded-lg bg-primary-700/60 hover:bg-primary-700 text-primary-fixed font-caption text-caption font-semibold flex items-center justify-between transition-colors">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">phone_android</span>
                        <span>Pratinjau Santri (SCR-01)</span>
                    </span>
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </button>
            </form>
            <div class="p-space-sm rounded-lg bg-primary-700/40 flex items-center justify-between">
                <div class="flex flex-col">
                    <span class="font-micro text-micro uppercase tracking-wider text-surface-muted/60">Versi Sistem</span>
                    <span class="font-label-code text-label-code text-primary-fixed"><?= e(APP_VERSION) ?></span>
                </div>
                <a href="<?= url('/logout') ?>" title="Keluar Sesi" class="w-8 h-8 rounded-lg flex items-center justify-center text-primary-fixed-dim hover:bg-primary-700 hover:text-surface-pure transition-colors">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Workspace Wrapper -->
    <div class="lg:pl-[260px]">
        <!-- Sticky Topbar -->
        <header class="fixed top-0 left-0 lg:left-[260px] right-0 h-16 bg-surface-pure/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-30 flex items-center justify-between px-space-md lg:px-space-lg gap-space-sm">
            <div class="flex items-center gap-space-sm min-w-0">
                <button type="button" class="lg:hidden w-9 h-9 rounded-lg bg-surface-muted flex items-center justify-center text-primary-900" onclick="AIKA.toggleMobileSidebar(true)" aria-label="Buka Menu">
                    <span class="material-symbols-outlined text-[20px]">menu</span>
                </button>
                <div class="flex items-center gap-space-xs font-subheading text-subheading min-w-0 truncate">
                    <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                        <?php if ($idx > 0): ?>
                            <span class="material-symbols-outlined text-text-muted text-[16px] shrink-0">chevron_right</span>
                        <?php endif; ?>
                        <span class="truncate <?= $idx === count($breadcrumbs) - 1 ? 'text-primary-700 font-body-strong text-body-strong' : 'text-text-muted font-body-default text-body-default hidden sm:inline' ?>">
                            <?= e($crumb) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div class="hidden xl:flex items-center gap-space-xs px-space-sm py-1 rounded-full bg-success-50 text-success-600 font-caption text-caption shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-success-600"></span>
                    <span><?= e(APP_PERIOD) ?></span>
                </div>
                <div class="hidden md:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-accent-gold-100 text-accent-gold-700 font-label-code text-label-code shrink-0">
                    <span class="font-bold">[MODE SIMULASI]</span>
                </div>
            </div>

            <!-- Right Role Switcher & User Profile -->
            <div class="flex items-center gap-space-sm lg:gap-space-md shrink-0">
                <form method="POST" action="<?= url('/switch-role') ?>" class="hidden sm:flex items-center gap-1 bg-surface-muted rounded-lg p-1">
                    <?= Auth::csrfField() ?>
                    <span class="material-symbols-outlined text-text-muted text-[18px] ml-1">switch_account</span>
                    <?php foreach (['lurah' => 'Lurah', 'sekretaris' => 'Sekretaris', 'bendahara' => 'Bendahara'] as $rKey => $rLabel): ?>
                        <button type="submit" name="target_role" value="<?= e($rKey) ?>"
                                class="px-space-sm py-1 rounded font-caption text-caption transition-colors <?= $user['role'] === $rKey ? 'bg-surface-pure shadow-sm text-primary-700 font-semibold' : 'text-text-muted hover:text-on-surface' ?>">
                            <?= e($rLabel) ?>
                        </button>
                    <?php endforeach; ?>
                </form>
                <div class="hidden sm:block h-6 w-px bg-surface-border"></div>
                <div class="flex items-center gap-space-sm">
                    <div class="flex flex-col text-right">
                        <span class="font-body-strong text-body-strong leading-tight text-text-dominant"><?= e($user['name']) ?></span>
                        <div class="flex items-center justify-end gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-success-600"></span>
                            <span class="font-micro text-micro text-text-muted uppercase tracking-wider"><?= e($roleTitle) ?> • ONLINE</span>
                        </div>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-on-primary font-caption text-caption font-bold">
                        <?= e(initials((string) $user['name'])) ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Page Content -->
        <main class="relative pt-16 bg-surface-muted w-full min-h-screen">
            <div class="px-space-md lg:px-space-lg py-space-lg max-w-[1440px] mx-auto w-full">
                <?= $content ?>
            </div>
        </main>
    </div>

    <?php component('toast'); ?>
</body>
</html>
