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

                    <div class="rounded-xl bg-accent-gold-100 p-space-sm mb-space-lg flex items-start gap-2">
                        <span class="material-symbols-outlined text-accent-gold-700 text-[18px] shrink-0 mt-0.5">science</span>
                        <div class="font-caption text-caption text-accent-gold-700 leading-snug">
                            <span class="font-label-code font-bold">[SCR-00 MODE SIMULASI]</span> Gunakan form masuk di bawah (password default: <code class="font-label-code bg-surface-pure px-1 rounded font-semibold">aika2026</code>) atau pilih akun uji cepat di sebelah kanan.
                        </div>
                    </div>

                    <form method="POST" action="<?= url('/login') ?>" class="space-y-space-md">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="username" class="block font-body-strong text-caption text-text-dominant mb-1">Username / NIP / NIS</label>
                            <input id="username" name="username" type="text" required placeholder="Misal: lurah, sekretaris, bendahara, atau santri"
                                   class="w-full px-3.5 py-2.5 rounded-lg bg-surface-muted border border-surface-border text-body-default text-text-dominant focus:bg-surface-pure focus:outline-none"/>
                        </div>
                        <div>
                            <label for="password" class="block font-body-strong text-caption text-text-dominant mb-1">Kata Sandi</label>
                            <input id="password" name="password" type="password" required value="aika2026"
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

            <!-- Right Panel: 1-Click Role Switcher Simulation -->
            <div class="lg:col-span-7 bg-primary-900 text-on-primary rounded-2xl shadow-md p-space-lg flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-space-sm">
                        <span class="font-label-code text-micro uppercase tracking-wider px-2.5 py-1 rounded-full bg-primary-700 text-primary-fixed">UAT & Demo Role Switcher</span>
                        <span class="font-caption text-caption text-primary-fixed-dim"><?= e(APP_PERIOD) ?></span>
                    </div>
                    <h2 class="font-headline-md text-headline-md text-surface-pure">Masuk Cepat Berdasarkan Peran</h2>
                    <p class="font-body-default text-body-default text-primary-100/80 mt-1 mb-space-lg">
                        Uji pemisahan hak akses (<em class="italic">Strict Role-Partitioned Visibility</em>) antara Santri, Lurah Pondok, Sekretaris, dan Bendahara secara langsung.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                        <?php
                        $pengurusShown = [];
                        $santriShown = [];
                        foreach ($demoAccounts as $acc) {
                            if ($acc['role'] === 'santri') {
                                $santriShown[] = $acc;
                            } else {
                                $pengurusShown[] = $acc;
                            }
                        }
                        ?>
                        <?php foreach (array_slice($pengurusShown, 0, 3) as $acc): ?>
                            <form method="POST" action="<?= url('/switch-user') ?>">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $acc['id'] ?>"/>
                                <button type="submit" class="w-full text-left p-space-md rounded-xl bg-primary-700/60 hover:bg-primary-700 border border-primary-600/40 transition-all flex items-start justify-between gap-2 group">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-label-code text-micro px-1.5 py-0.5 rounded bg-primary-900 text-secondary-fixed"><?= e(strtoupper($acc['role'])) ?></span>
                                            <span class="font-label-code text-micro text-primary-fixed-dim"><?= e($acc['code_id']) ?></span>
                                        </div>
                                        <div class="font-body-strong text-body-strong text-surface-pure mt-1.5"><?= e($acc['name']) ?></div>
                                        <div class="font-caption text-caption text-primary-100/80"><?= e($acc['sub_role_label']) ?></div>
                                    </div>
                                    <span class="material-symbols-outlined text-primary-fixed group-hover:translate-x-0.5 transition-transform text-[20px]">arrow_forward</span>
                                </button>
                            </form>
                        <?php endforeach; ?>

                        <?php if (!empty($santriShown)): ?>
                            <?php $primarySantri = $santriShown[0]; ?>
                            <form method="POST" action="<?= url('/switch-user') ?>">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $primarySantri['id'] ?>"/>
                                <button type="submit" class="w-full text-left p-space-md rounded-xl bg-secondary-container/15 hover:bg-secondary-container/25 border border-secondary-fixed-dim/40 transition-all flex items-start justify-between gap-2 group">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-label-code text-micro px-1.5 py-0.5 rounded bg-secondary-fixed text-on-secondary-fixed-variant font-bold">SANTRI MOBILE</span>
                                            <span class="font-label-code text-micro text-secondary-fixed">NIS <?= e($primarySantri['code_id']) ?></span>
                                        </div>
                                        <div class="font-body-strong text-body-strong text-surface-pure mt-1.5"><?= e($primarySantri['name']) ?></div>
                                        <div class="font-caption text-caption text-primary-100/80">Kamar <?= e($primarySantri['kamar']) ?> • SCR-01</div>
                                    </div>
                                    <span class="material-symbols-outlined text-secondary-fixed group-hover:translate-x-0.5 transition-transform text-[20px]">phone_android</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Other demo santri pills for privacy testing -->
                    <div class="mt-space-lg">
                        <div class="font-micro text-micro uppercase tracking-wider text-primary-fixed-dim mb-2">Persona Santri Uji Lainnya (Uji Isolasi Tagihan):</div>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach (array_slice($santriShown, 1) as $s): ?>
                                <form method="POST" action="<?= url('/switch-user') ?>">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $s['id'] ?>"/>
                                    <button type="submit" class="px-3 py-1.5 rounded-full bg-primary-700/50 hover:bg-primary-700 text-primary-fixed font-caption text-caption transition-colors flex items-center gap-1.5">
                                        <span class="font-label-code text-micro"><?= e($s['code_id']) ?></span>
                                        <span><?= e($s['name']) ?></span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="mt-space-lg pt-space-md border-t border-primary-700/60 font-caption text-caption text-primary-100/75 flex items-start gap-2">
                    <span class="material-symbols-outlined text-secondary-fixed text-[18px] shrink-0">lock_person</span>
                    <span>Prinsip Amanah: Data keuangan syahriah terkunci eksklusif untuk Bendahara (Ust. Hanif) dan hanya menampilkan tagihan milik sendiri pada akun Santri.</span>
                </div>
            </div>
        </div>
    </main>
    <?php component('toast'); ?>
</body>
</html>
