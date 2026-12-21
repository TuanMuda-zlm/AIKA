<?php
$user = $currentUser ?? Auth::user();
$activeTab = $activeTab ?? 'chat';
$santriList = $santriList ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php component('tailwind_head', ['pageTitle' => $pageTitle ?? 'Chatbot Santri AIKA']); ?>
</head>
<body class="bg-surface-muted font-body-default text-text-dominant flex flex-col min-h-[100dvh]">
    <!-- Sticky Top Header (Mobile-First Shell, centered cleanly on wide screens) -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-surface-pure/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(15,56,44,0.06)]">
        <div class="max-w-2xl mx-auto h-16 px-space-md flex items-center justify-between gap-space-sm">
            <div class="flex items-center gap-space-sm min-w-0">
                <img alt="Logo AIKA Al Barokah" class="h-9 w-9 rounded-lg object-contain flex-shrink-0 shadow-sm" src="<?= asset('img/logo-aika.svg') ?>"/>
                <div class="flex flex-col min-w-0">
                    <div class="flex items-center gap-space-xs">
                        <h1 class="font-subheading text-subheading font-bold text-primary-900 truncate">AIKA Al Barokah</h1>
                        <span class="inline-flex items-center gap-1 px-space-xs py-0.5 rounded-full bg-success-50 text-success-600 font-micro text-micro flex-shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-success-600 animate-pulse"></span>Terverifikasi
                        </span>
                    </div>
                    <span class="font-caption text-caption text-text-muted truncate">Asisten Resmi Berbasis SOP</span>
                </div>
            </div>
            <div class="flex items-center gap-space-xs flex-shrink-0">
                <?php if (Auth::isDemoSwitchEnabled()): ?>
                <button type="button" onclick="AIKA.openModal('modal-santri-switcher')" aria-label="Ganti Akun Pengujian Santri"
                        class="flex items-center gap-space-xs px-space-sm py-1 rounded-full bg-primary-50 hover:bg-primary-100 text-primary-700 min-h-[40px] transition-colors">
                    <div class="w-7 h-7 rounded-full bg-primary flex items-center justify-center text-on-primary font-micro text-micro font-bold">
                        <?= e(initials((string) $user['name'])) ?>
                    </div>
                    <div class="hidden sm:flex flex-col text-left pr-1">
                        <span class="font-micro text-micro text-primary-900 leading-tight font-semibold"><?= e($user['name']) ?></span>
                        <span class="font-micro text-micro text-text-muted leading-tight">Kamar <?= e($user['kamar'] ?? '-') ?></span>
                    </div>
                    <span class="material-symbols-outlined text-[16px] text-primary-700">expand_more</span>
                </button>
                <?php else: ?>
                <a href="<?= url('/santri?tab=profil') ?>" aria-label="Profil Santri"
                   class="flex items-center gap-space-xs px-space-sm py-1 rounded-full bg-primary-50 hover:bg-primary-100 text-primary-700 min-h-[40px] transition-colors">
                    <div class="w-7 h-7 rounded-full bg-primary flex items-center justify-center text-on-primary font-micro text-micro font-bold">
                        <?= e(initials((string) $user['name'])) ?>
                    </div>
                    <div class="hidden sm:flex flex-col text-left pr-1">
                        <span class="font-micro text-micro text-primary-900 leading-tight font-semibold"><?= e($user['name']) ?></span>
                        <span class="font-micro text-micro text-text-muted leading-tight">Kamar <?= e($user['kamar'] ?? '-') ?></span>
                    </div>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Scrollable Viewport -->
    <main class="flex-1 w-full max-w-2xl mx-auto pt-16 pb-24 bg-surface-muted flex flex-col">
        <?= $content ?>
    </main>

    <!-- Sticky Bottom 4-Tab Navigation -->
    <nav class="fixed bottom-0 left-0 right-0 z-50 bg-surface-pure/95 backdrop-blur-xl shadow-[0_-2px_12px_rgba(15,56,44,0.06)] border-t border-surface-border/60">
        <div class="max-w-2xl mx-auto flex justify-around items-center h-16 px-space-xs">
            <a href="<?= url('/santri?tab=chat') ?>"
               class="flex flex-col items-center justify-center gap-0.5 min-w-[44px] min-h-[44px] flex-1 transition-colors <?= $activeTab === 'chat' ? 'text-primary-700 font-body-strong' : 'text-text-muted font-caption text-caption hover:text-primary-700' ?>">
                <span class="material-symbols-outlined text-[22px]">chat_bubble</span>
                <span class="text-[11px]">Tanya AIKA</span>
            </a>
            <a href="<?= url('/santri?tab=sop') ?>"
               class="flex flex-col items-center justify-center gap-0.5 min-w-[44px] min-h-[44px] flex-1 transition-colors <?= $activeTab === 'sop' ? 'text-primary-700 font-body-strong' : 'text-text-muted font-caption text-caption hover:text-primary-700' ?>">
                <span class="material-symbols-outlined text-[22px]">menu_book</span>
                <span class="text-[11px]">Arsip SOP</span>
            </a>
            <a href="<?= url('/santri?tab=izin') ?>"
               class="flex flex-col items-center justify-center gap-0.5 min-w-[44px] min-h-[44px] flex-1 transition-colors <?= $activeTab === 'izin' ? 'text-primary-700 font-body-strong' : 'text-text-muted font-caption text-caption hover:text-primary-700' ?>">
                <span class="material-symbols-outlined text-[22px]">fact_check</span>
                <span class="text-[11px]">Perizinan & Tiket</span>
            </a>
            <a href="<?= url('/santri?tab=profil') ?>"
               class="flex flex-col items-center justify-center gap-0.5 min-w-[44px] min-h-[44px] flex-1 transition-colors <?= $activeTab === 'profil' ? 'text-primary-700 font-body-strong' : 'text-text-muted font-caption text-caption hover:text-primary-700' ?>">
                <span class="material-symbols-outlined text-[22px]">account_circle</span>
                <span class="text-[11px]">Kamar Santri</span>
            </a>
        </div>
    </nav>

    <?php if (Auth::isDemoSwitchEnabled()): ?>
    <!-- Santri Account & Role Switcher Modal (Dev Only) -->
    <div id="modal-santri-switcher" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
        <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
            <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
                <div>
                    <h3 class="font-body-strong text-subheading font-semibold">Simulasi Ganti Akun</h3>
                    <p class="font-caption text-caption text-primary-fixed-dim">Uji privasi tagihan antar santri & portal pengurus</p>
                </div>
                <button type="button" onclick="AIKA.closeModal('modal-santri-switcher')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
            <div class="p-space-md flex flex-col gap-3 max-h-[70vh] overflow-y-auto">
                <div class="font-micro text-micro uppercase tracking-wider text-text-muted">Pilih Persona Santri (SCR-01)</div>
                <form method="POST" action="<?= url('/switch-user') ?>" class="flex flex-col gap-2">
                    <?= Auth::csrfField() ?>
                    <?php foreach ($santriList as $s): ?>
                        <button type="submit" name="user_id" value="<?= (int) $s['id'] ?>"
                                class="w-full text-left p-2.5 rounded-xl border transition-colors flex items-center justify-between <?= (int) $s['id'] === (int) $user['id'] ? 'bg-primary-50 border-primary-700' : 'bg-surface-muted border-transparent hover:bg-primary-50/50' ?>">
                            <div>
                                <div class="font-body-strong text-caption text-primary-900"><?= e($s['name']) ?> <span class="font-label-code text-text-muted">(NIS <?= e($s['code_id']) ?>)</span></div>
                                <div class="font-micro text-micro text-text-muted">Kamar <?= e($s['kamar'] ?? '-') ?></div>
                            </div>
                            <?php if ((int) $s['id'] === (int) $user['id']): ?>
                                <span class="font-micro text-micro px-2 py-0.5 rounded-full bg-primary-700 text-on-primary">Aktif</span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </form>

                <div class="border-t border-surface-border pt-3">
                    <div class="font-micro text-micro uppercase tracking-wider text-text-muted mb-2">Beralih ke Portal Pengurus</div>
                    <form method="POST" action="<?= url('/switch-role') ?>" class="grid grid-cols-3 gap-2">
                        <?= Auth::csrfField() ?>
                        <button type="submit" name="target_role" value="lurah" class="py-2 px-2 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-900 font-caption text-caption font-semibold">Lurah</button>
                        <button type="submit" name="target_role" value="sekretaris" class="py-2 px-2 rounded-lg bg-info-50 hover:bg-info-50/80 text-info-600 font-caption text-caption font-semibold">Sekretaris</button>
                        <button type="submit" name="target_role" value="bendahara" class="py-2 px-2 rounded-lg bg-accent-gold-100 hover:bg-accent-gold-100/80 text-accent-gold-700 font-caption text-caption font-semibold">Bendahara</button>
                    </form>
                </div>

                <a href="<?= url('/logout') ?>" class="w-full py-2.5 rounded-lg bg-critical-50 text-critical-600 font-caption text-caption font-semibold text-center hover:bg-error-container transition-colors">
                    Keluar ke Gerbang Login (SCR-00)
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php component('toast'); ?>
</body>
</html>
