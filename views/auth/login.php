<!DOCTYPE html>
<html lang="id">
<head>
    <?php component('tailwind_head', ['pageTitle' => $pageTitle ?? 'Masuk AIKA Al Barokah']); ?>
</head>
<body class="bg-surface-muted font-body-default text-text-dominant min-h-screen flex flex-col justify-between">
    <main class="flex-1 flex items-center justify-center p-space-md lg:p-space-xl">
        <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-stretch">
            <!-- Left Panel: Brand & Login Form -->
            <div class="lg:col-span-5 bg-surface-pure rounded-2xl shadow-md p-space-lg flex flex-col justify-between border border-surface-border">
                <div>
                    <div class="flex items-center gap-space-sm mb-space-lg">
                        <img src="<?= asset('img/logo-aika.svg') ?>" alt="Logo AIKA" class="w-11 h-11 rounded-xl shadow-sm"/>
                        <div>
                            <h1 class="font-headline-sm text-headline-sm text-primary-900 leading-tight font-bold">AIKA Al Barokah</h1>
                            <p class="font-caption text-caption text-text-muted">Asisten Informasi Kepesantrenan</p>
                        </div>
                    </div>

                    <div class="rounded-xl bg-primary-50 border border-primary-100 p-space-sm mb-space-lg flex items-start gap-2">
                        <span class="material-symbols-outlined text-primary-700 text-[18px] shrink-0 mt-0.5">shield</span>
                        <div class="font-caption text-caption text-primary-900 leading-snug">
                            Masuk menggunakan akun resmi Pondok Pesantren Al Barokah (Username, NIP Pengurus, atau NIS Santri).
                        </div>
                    </div>

                    <form method="POST" action="<?= url('/login') ?>" class="space-y-space-md">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="username" class="block font-body-strong text-caption text-text-dominant mb-1">Username / NIP / NIS</label>
                            <input id="username" name="username" type="text" required autocomplete="username" placeholder="Masukkan username, NIP, atau NIS"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-surface-muted border border-surface-border text-body-default text-text-dominant focus:bg-surface-pure focus:outline-none"/>
                        </div>
                        <div>
                            <label for="password" class="block font-body-strong text-caption text-text-dominant mb-1">Kata Sandi</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-surface-muted border border-surface-border text-body-default text-text-dominant focus:bg-surface-pure focus:outline-none"/>
                        </div>
                        <button type="submit" class="w-full py-2.5 px-space-md rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm transition-colors flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">login</span>
                            <span>Masuk ke Sistem AIKA</span>
                        </button>
                    </form>
                </div>

                <div class="mt-space-lg pt-space-md border-t border-surface-border flex items-center justify-between font-caption text-caption text-text-muted">
                    <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px] text-primary-700">verified_user</span> Zero-Hallucination Safe</span>
                    <span class="font-label-code"><?= e(APP_VERSION) ?></span>
                </div>
            </div>

            <!-- Right Panel: Info & Role Access Overview (or Dev Switcher when explicitly enabled) -->
            <div class="lg:col-span-7 bg-primary-900 text-on-primary rounded-2xl shadow-md p-space-lg flex flex-col justify-between">
                <?php if (!empty($allowDemoSwitch) && !empty($demoAccounts)): ?>
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-space-sm">
                            <span class="font-label-code text-micro uppercase tracking-wider px-2.5 py-1 rounded-full bg-primary-700 text-primary-fixed">Pengembangan Lokal</span>
                            <span class="font-caption text-caption text-primary-fixed-dim"><?= e(APP_PERIOD) ?></span>
                        </div>
                        <h2 class="font-headline-md text-headline-md text-surface-pure">Masuk Cepat Berdasarkan Peran</h2>
                        <p class="font-body-default text-body-default text-primary-100/80 mt-1 mb-space-lg">
                            Pilih peran untuk pengujian lokal (hanya aktif ketika <code>ALLOW_DEMO_SWITCH=true</code>).
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                            <?php foreach (array_slice($demoAccounts, 0, 4) as $acc): ?>
                                <form method="POST" action="<?= url('/switch-user') ?>">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $acc['id'] ?>"/>
                                    <button type="submit" class="w-full text-left p-space-md rounded-xl bg-primary-700/60 hover:bg-primary-700 border border-primary-600/40 transition-all flex items-start justify-between gap-2 group">
                                        <div>
                                            <span class="font-label-code text-micro px-1.5 py-0.5 rounded bg-primary-900 text-secondary-fixed"><?= e(strtoupper($acc['role'])) ?></span>
                                            <div class="font-body-strong text-body-strong text-surface-pure mt-1.5"><?= e($acc['name']) ?></div>
                                            <div class="font-caption text-caption text-primary-100/80"><?= e($acc['sub_role_label']) ?></div>
                                        </div>
                                        <span class="material-symbols-outlined text-primary-fixed text-[20px]">arrow_forward</span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-space-sm">
                            <span class="font-label-code text-micro uppercase tracking-wider px-2.5 py-1 rounded-full bg-primary-700 text-primary-fixed">Portal Resmi Pesantren</span>
                            <span class="font-caption text-caption text-primary-fixed-dim"><?= e(APP_PERIOD) ?></span>
                        </div>
                        <h2 class="font-headline-md text-headline-md text-surface-pure">Asisten Informasi Kepesantrenan Al Barokah</h2>
                        <p class="font-body-default text-body-default text-primary-100/80 mt-2 mb-space-lg leading-relaxed">
                            AIKA membantu santri dan pengurus mengakses informasi tata tertib, jadwal kegiatan, perizinan, dan administrasi syahriah berdasarkan dokumen resmi Pondok Pesantren Putra Putri Al-Barokah Yogyakarta.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                            <div class="p-space-md rounded-xl bg-primary-700/40 border border-primary-600/30">
                                <span class="material-symbols-outlined text-secondary-fixed text-[22px]">forum</span>
                                <div class="font-body-strong text-body-strong text-surface-pure mt-1">Santri</div>
                                <p class="font-caption text-caption text-primary-100/75 mt-0.5">Tanya jawab AIKA, jadwal kegiatan, arsip SOP aktif, tagihan pribadi, dan tiket eskalasi.</p>
                            </div>
                            <div class="p-space-md rounded-xl bg-primary-700/40 border border-primary-600/30">
                                <span class="material-symbols-outlined text-secondary-fixed text-[22px]">admin_panel_settings</span>
                                <div class="font-body-strong text-body-strong text-surface-pure mt-1">Lurah Pondok</div>
                                <p class="font-caption text-caption text-primary-100/75 mt-0.5">Pengawasan operasional, pengesahan dokumen resmi, disposisi tiket, dan manajemen hak akses.</p>
                            </div>
                            <div class="p-space-md rounded-xl bg-primary-700/40 border border-primary-600/30">
                                <span class="material-symbols-outlined text-secondary-fixed text-[22px]">description</span>
                                <div class="font-body-strong text-body-strong text-surface-pure mt-1">Sekretaris</div>
                                <p class="font-caption text-caption text-primary-100/75 mt-0.5">Pengelolaan korpus PDF Knowledge Base, sinkronisasi indeks, jadwal kegiatan, dan tiket SOP.</p>
                            </div>
                            <div class="p-space-md rounded-xl bg-primary-700/40 border border-primary-600/30">
                                <span class="material-symbols-outlined text-secondary-fixed text-[22px]">account_balance_wallet</span>
                                <div class="font-body-strong text-body-strong text-surface-pure mt-1">Bendahara</div>
                                <p class="font-caption text-caption text-primary-100/75 mt-0.5">Pengelolaan eksklusif tagihan syahriah, pencatatan pembayaran, dan rekap administrasi keuangan.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mt-space-lg pt-space-md border-t border-primary-700/60 font-caption text-caption text-primary-100/75 flex items-start gap-2">
                    <span class="material-symbols-outlined text-secondary-fixed text-[18px] shrink-0">lock_person</span>
                    <span>Keamanan &amp; Privasi: Setiap pengguna hanya dapat mengakses fitur dan data sesuai peran resmi yang ditetapkan di database.</span>
                </div>
            </div>
        </div>
    </main>
    <?php component('toast'); ?>
</body>
</html>
