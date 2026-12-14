<?php
$user = $currentUser;
?>
<div class="flex flex-col w-full gap-space-lg">
    <?php component('simulation_banner', [
        'badge' => '[SANDBOX RBAC ACTIVE]',
        'title' => 'Manajemen Hak Akses & Partisi Data Pesantren Al Barokah',
        'desc' => 'Kredensial terisolasi secara amanah tanpa kebocoran data finansial santri (<em>Hifzhul Amanah</em>).',
        'rightText' => 'Amanah RBAC v2.4',
    ]); ?>

    <!-- Page Header -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-space-md bg-surface-pure p-space-lg rounded-xl shadow-sm">
        <div class="flex flex-col gap-1 max-w-3xl">
            <div class="flex items-center gap-space-xs text-primary-700 font-micro uppercase tracking-wider font-bold">
                <span class="material-symbols-outlined text-[16px]">admin_panel_settings</span>
                <span>Security &amp; Role-Based Governance (Khusus Lurah)</span>
            </div>
            <h1 class="font-headline-md text-headline-md text-primary-900 font-bold tracking-tight">Hak Akses &amp; Manajemen Peran Pengurus</h1>
            <p class="font-body-default text-body-default text-text-muted">
                Konfigurasi kewenangan berjenjang (Lurah, Sekretariat, Bendahara, Santri) dan simulasi peralihan akun uji internal.
            </p>
        </div>
        <button type="button" onclick="AIKA.openModal('modal-add-user')" class="inline-flex items-center gap-1.5 px-space-md py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm shrink-0">
            <span class="material-symbols-outlined text-[18px]">person_add</span>
            <span>+ Tambah Akun Uji</span>
        </button>
    </div>

    <!-- 4 Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
        <div class="bg-surface-pure p-space-md rounded-xl shadow-sm"><div class="font-caption text-caption text-text-muted">Akun Pengurus Aktif</div><div class="font-headline-lg text-headline-lg font-bold text-primary-900 mt-1"><?= $counts['pengurus'] ?></div><div class="font-micro text-micro text-success-600 mt-1">Terverifikasi RBAC</div></div>
        <div class="bg-surface-pure p-space-md rounded-xl shadow-sm"><div class="font-caption text-caption text-text-muted">Persona Uji Santri</div><div class="font-headline-lg text-headline-lg font-bold mt-1"><?= $counts['santri'] ?></div><div class="font-micro text-micro text-info-600 mt-1">SCR-01 Terisolasi</div></div>
        <div class="bg-surface-pure p-space-md rounded-xl shadow-sm"><div class="font-caption text-caption text-text-muted">Partisi Finansial</div><div class="font-headline-lg text-headline-lg font-bold text-accent-gold-700 mt-1">100%</div><div class="font-micro text-micro text-text-muted mt-1">Eksklusif Bendahara</div></div>
        <div class="bg-surface-pure p-space-md rounded-xl shadow-sm"><div class="font-caption text-caption text-text-muted">Percobaan 403 Diblokir</div><div class="font-headline-lg text-headline-lg font-bold text-critical-600 mt-1"><?= $counts['blocked'] ?></div><div class="font-micro text-micro text-text-muted mt-1">Gatekeeper Aktif</div></div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
        <!-- Left 8 Cols -->
        <div class="lg:col-span-8 flex flex-col gap-space-lg">
            <!-- Daftar Akun -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col gap-space-md">
                <form method="GET" action="<?= url('/rbac') ?>" class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-primary-900 font-bold">Daftar Akun Pengurus &amp; Santri Uji</h2>
                        <p class="font-caption text-caption text-text-muted">Pemetaan peran dan partisi privasi keuangan</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input name="q" value="<?= e($search) ?>" type="text" placeholder="Cari NIP/NIS atau nama..." class="px-3 py-1.5 bg-surface-muted rounded-lg text-caption w-44"/>
                        <select name="role" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-surface-muted rounded-lg text-caption">
                            <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Semua Peran</option>
                            <option value="lurah" <?= $roleFilter === 'lurah' ? 'selected' : '' ?>>Lurah</option>
                            <option value="sekretaris" <?= $roleFilter === 'sekretaris' ? 'selected' : '' ?>>Sekretariat</option>
                            <option value="bendahara" <?= $roleFilter === 'bendahara' ? 'selected' : '' ?>>Bendahara</option>
                            <option value="santri" <?= $roleFilter === 'santri' ? 'selected' : '' ?>>Santri</option>
                        </select>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left font-body-default text-body-default border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low text-text-muted font-caption text-caption uppercase tracking-wider">
                                <th class="py-2.5 px-3 rounded-l-lg">Pengguna &amp; ID</th>
                                <th class="py-2.5 px-3">Peran</th>
                                <th class="py-2.5 px-3">Privasi Keuangan</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3 rounded-r-lg text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low">
                            <?php foreach ($usersList as $uRow): ?>
                                <tr class="hover:bg-surface-container-low/40">
                                    <td class="py-3 px-3">
                                        <div class="font-body-strong text-caption text-primary-900"><?= e($uRow['name']) ?></div>
                                        <div class="font-label-code text-micro text-text-muted"><?= e($uRow['code_id']) ?> • @<?= e($uRow['username']) ?></div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <form method="POST" action="<?= url('/rbac/update-role') ?>" class="inline">
                                            <?= Auth::csrfField() ?>
                                            <input type="hidden" name="target_user_id" value="<?= (int) $uRow['id'] ?>"/>
                                            <select name="new_role" onchange="this.form.submit()" class="px-2 py-1 rounded bg-surface-muted text-caption font-semibold" <?= (int) $uRow['id'] === (int) $user['id'] ? 'disabled' : '' ?>>
                                                <?php foreach (['lurah' => 'Lurah', 'sekretaris' => 'Sekretaris', 'bendahara' => 'Bendahara', 'santri' => 'Santri'] as $rk => $rl): ?>
                                                    <option value="<?= e($rk) ?>" <?= $uRow['role'] === $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="py-3 px-3">
                                        <?php
                                        $privLabel = match ($uRow['financial_privacy']) {
                                            'full' => ['bg' => 'bg-success-50 text-success-600', 'txt' => 'Akses Penuh'],
                                            'aggregate' => ['bg' => 'bg-accent-gold-100 text-accent-gold-700', 'txt' => 'Agregat Saja'],
                                            'denied' => ['bg' => 'bg-critical-50 text-critical-600', 'txt' => 'Dilarang (403)'],
                                            default => ['bg' => 'bg-info-50 text-info-600', 'txt' => 'Tagihan Diri'],
                                        };
                                        ?>
                                        <span class="px-2 py-0.5 rounded-full font-micro text-micro font-semibold <?= $privLabel['bg'] ?>"><?= e($privLabel['txt']) ?></span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="font-caption text-caption font-semibold <?= $uRow['is_active'] ? 'text-success-600' : 'text-text-muted' ?>">
                                            <?= $uRow['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <?php if ((int) $uRow['id'] !== (int) $user['id']): ?>
                                            <form method="POST" action="<?= url('/rbac/toggle-user') ?>" class="inline">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="target_user_id" value="<?= (int) $uRow['id'] ?>"/>
                                                <button type="submit" class="px-2.5 py-1 rounded bg-surface-muted hover:bg-primary-50 text-caption font-caption font-semibold">
                                                    <?= $uRow['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="font-micro text-micro text-primary-700">Sesi Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Matriks RBAC Antar Modul -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col gap-space-md">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-primary-900 font-bold">Matriks RBAC Antar Modul (FR-01 s/d FR-08)</h3>
                    <p class="font-caption text-caption text-text-muted">Batas isolasi data antara Lurah, Sekretariat, Bendahara, dan Santri</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left font-body-default text-body-default border-collapse">
                        <thead>
                            <tr class="bg-primary-900 text-on-primary font-caption text-caption uppercase tracking-wider">
                                <th class="py-3 px-3 rounded-l-lg">Modul</th>
                                <th class="py-3 px-3">Lurah</th>
                                <th class="py-3 px-3">Sekretariat</th>
                                <th class="py-3 px-3">Bendahara</th>
                                <th class="py-3 px-3 rounded-r-lg">Santri</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low">
                            <?php foreach ($matrix as $modKey => $mod): ?>
                                <tr class="hover:bg-surface-container-low/30">
                                    <td class="py-3 px-3 font-body-strong text-caption text-primary-900"><?= e($mod['label']) ?></td>
                                    <?php foreach (['lurah', 'sekretaris', 'bendahara', 'santri'] as $rKey): ?>
                                        <?php
                                        $cell = $mod['roles'][$rKey] ?? null;
                                        $lvl = $cell['access_level'] ?? 'none';
                                        $cls = match ($lvl) {
                                            'full', 'approve', 'manage' => 'bg-primary-50 text-primary-700 font-semibold',
                                            'aggregate' => 'bg-accent-gold-100 text-accent-gold-700 font-semibold',
                                            'self_only', 'read' => 'bg-info-50 text-info-600',
                                            default => 'bg-critical-50 text-critical-600 font-semibold',
                                        };
                                        ?>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded font-caption text-micro <?= $cls ?>"><?= e($cell['badge_label'] ?? 'Dilarang') ?></span>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right 4 Cols -->
        <div class="lg:col-span-4 flex flex-col gap-space-lg">
            <!-- Simulator Ganti Peran -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-body-strong text-body-strong text-primary-900">Simulator Ganti Peran Cepat</h3>
                    <span class="px-2 py-0.5 rounded bg-accent-gold-100 text-accent-gold-700 font-label-code text-micro">UAT Demo</span>
                </div>
                <p class="font-caption text-caption text-text-muted">Uji coba isolasi menu dan pemblokiran HTTP 403 secara langsung:</p>
                <form method="POST" action="<?= url('/switch-user') ?>" class="flex flex-col gap-2">
                    <?= Auth::csrfField() ?>
                    <?php foreach ($impersonateTargets as $imp): ?>
                        <button type="submit" name="user_id" value="<?= (int) $imp['id'] ?>"
                                class="w-full text-left p-space-sm rounded-lg flex items-center justify-between transition-colors <?= (int) $imp['id'] === (int) $user['id'] ? 'bg-primary-50 text-primary-900 border border-primary-700' : 'bg-surface-container-low hover:bg-surface-container-high' ?>">
                            <div>
                                <div class="font-body-strong text-caption"><?= e($imp['name']) ?></div>
                                <div class="font-micro text-micro text-text-muted"><?= e($imp['sub_role_label']) ?></div>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-primary-700"><?= (int) $imp['id'] === (int) $user['id'] ? 'check_circle' : 'arrow_forward' ?></span>
                        </button>
                    <?php endforeach; ?>
                </form>
            </div>

            <!-- Audit Log Akses Terakhir -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-body-strong text-body-strong text-primary-900">Audit Log Akses Terakhir</h3>
                    <a href="<?= url('/dashboard/export-logs') ?>" class="font-micro text-micro text-primary-700 hover:underline">Export CSV</a>
                </div>
                <div class="flex flex-col gap-2">
                    <?php foreach ($auditLogs as $log): ?>
                        <?php
                        $bg = match ($log['severity']) {
                            'critical' => 'bg-critical-50 text-critical-600',
                            'success' => 'bg-success-50 text-success-600',
                            'warning' => 'bg-warning-50 text-warning-600',
                            default => 'bg-surface-container-low text-text-dominant',
                        };
                        ?>
                        <div class="p-2.5 rounded-lg <?= $bg ?> flex flex-col gap-0.5">
                            <div class="flex items-center justify-between font-label-code text-micro font-bold">
                                <span><?= e($log['action']) ?></span>
                                <span><?= e(waktu_wib($log['created_at'])) ?></span>
                            </div>
                            <p class="font-caption text-caption leading-snug"><?= e($log['description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Akun Uji -->
<div id="modal-add-user" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Tambah Akun Uji Baru</h3>
            <button type="button" onclick="AIKA.closeModal('modal-add-user')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <form method="POST" action="<?= url('/rbac/store-user') ?>" class="p-space-lg space-y-space-sm">
            <?= Auth::csrfField() ?>
            <div><label class="block font-caption text-caption font-semibold mb-1">Nama Lengkap *</label><input name="name" required type="text" placeholder="Misal: Ust. Hasan" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/></div>
            <div class="grid grid-cols-2 gap-space-sm">
                <div><label class="block font-caption text-caption font-semibold mb-1">NIP / NIS *</label><input name="code_id" required type="text" placeholder="PND-020 / 24199" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border font-label-code"/></div>
                <div><label class="block font-caption text-caption font-semibold mb-1">Username *</label><input name="username" required type="text" placeholder="hasan_pengurus" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/></div>
            </div>
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Peran Utama *</label>
                    <select name="role" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border">
                        <option value="sekretaris">Sekretaris</option>
                        <option value="bendahara">Bendahara</option>
                        <option value="lurah">Lurah</option>
                        <option value="santri">Santri</option>
                    </select>
                </div>
                <div><label class="block font-caption text-caption font-semibold mb-1">Label Jabatan / Kamar</label><input name="sub_role_label" type="text" placeholder="Staf Sekretariat" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/></div>
            </div>
            <div><label class="block font-caption text-caption font-semibold mb-1">Kamar (Khusus Santri)</label><input name="kamar" type="text" placeholder="Opsional: Umar 04" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/></div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong">Simpan Akun (Sandinya: aika2026)</button>
        </form>
    </div>
</div>
