<?php
$user = $currentUser;
?>
<div class="flex flex-col w-full gap-space-lg">
    <?php component('simulation_banner', [
        'badge' => '[MODE SIMULASI PROTOTIPE]',
        'title' => 'Modul Keuangan Syahriah & Pengingat AIKA — Data Uji Terbatas',
        'desc' => 'Belum terhubung langsung ke AppSheet/Google Sheets atau payment gateway. Persetujuan pengingat hanya tampil pada simulasi akun santri (SCR-01) dan <strong>TIDAK mengirim WhatsApp nyata</strong>.',
        'rightText' => 'Sandbox Keuangan Aman',
    ]); ?>

    <!-- Header Halaman -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-space-xs font-micro text-micro uppercase tracking-wider text-primary-700 font-bold">
                <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span>
                <span>KEUANGAN &amp; SYAHRIAH • Akses Eksklusif Bendahara</span>
            </div>
            <h1 class="font-headline-md text-headline-md text-text-dominant">Manajemen Tagihan Syahriah &amp; Simulasi Pengingat</h1>
            <p class="font-body-default text-body-default text-text-muted max-w-3xl">
                Kelola data uji tagihan santri, verifikasi pelunasan tunai/transfer BSI, dan setujui pratinjau pengingat simulasi sebelum ditampilkan ke akun santri.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-space-sm shrink-0">
            <button type="button" onclick="AIKA.openModal('modal-add-billing')" class="inline-flex items-center gap-space-xs px-space-md py-2.5 rounded-lg bg-surface-pure text-text-dominant hover:bg-primary-50 transition-colors shadow-sm font-body-strong text-body-strong">
                <span class="material-symbols-outlined text-[18px] text-primary-700">add</span>
                <span>Input Data Uji Tagihan</span>
            </button>
            <button type="button" onclick="submitBatchSimulation()" class="inline-flex items-center gap-space-xs px-space-md py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary transition-colors shadow-sm font-body-strong text-body-strong">
                <span class="material-symbols-outlined text-[18px]">send</span>
                <span>Kirim Simulasi Terpilih (<span id="selected-count">0</span>)</span>
            </button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between gap-space-sm">
            <div class="flex items-center justify-between"><span class="font-caption text-caption text-text-muted">Total Santri Terdata</span><span class="w-8 h-8 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">groups</span></span></div>
            <div class="flex items-baseline justify-between"><span class="font-headline-md text-headline-md"><?= $stats['total'] ?> Tagihan</span><span class="px-2 py-0.5 rounded-full bg-primary-50 text-primary-700 font-micro text-micro">Data Uji Aktif</span></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between gap-space-sm">
            <div class="flex items-center justify-between"><span class="font-caption text-caption text-text-muted">Sudah Lunas</span><span class="w-8 h-8 rounded-lg bg-success-50 text-success-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">verified</span></span></div>
            <div class="flex items-baseline justify-between"><span class="font-headline-md text-headline-md"><?= $stats['paid'] ?> Santri</span><span class="px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-micro text-micro"><?= $stats['paid_pct'] ?>% Lunas</span></div>
            <div class="w-full h-1.5 rounded-full bg-surface-muted overflow-hidden"><div class="h-full bg-success-600 rounded-full" style="width: <?= $stats['paid_pct'] ?>%"></div></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between gap-space-sm">
            <div class="flex items-center justify-between"><span class="font-caption text-caption text-text-muted">Belum Bayar / Menunggak</span><span class="w-8 h-8 rounded-lg bg-warning-50 text-warning-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">notifications_active</span></span></div>
            <div class="flex items-baseline justify-between"><span class="font-headline-md text-headline-md"><?= $stats['unpaid'] ?> Santri</span><span class="px-2 py-0.5 rounded-full bg-warning-50 text-warning-600 font-micro text-micro">Perlu Pengingat</span></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between gap-space-sm">
            <div class="flex items-center justify-between"><span class="font-caption text-caption text-text-muted">Data Tidak Lengkap</span><span class="w-8 h-8 rounded-lg bg-critical-50 text-critical-600 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">error_outline</span></span></div>
            <div class="flex items-baseline justify-between"><span class="font-headline-md text-headline-md"><?= $stats['incomplete'] ?> Santri</span><span class="px-2 py-0.5 rounded-full bg-critical-50 text-critical-600 font-micro text-micro">Cek Nominal/Tempo</span></div>
        </div>
    </div>

    <!-- Tabel Tagihan Syahriah -->
    <div class="bg-surface-pure rounded-xl shadow-sm overflow-hidden flex flex-col">
        <form method="GET" action="<?= url('/billing') ?>" class="p-space-md bg-surface-muted/60 flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
            <div class="relative flex-1 max-w-md">
                <span class="material-symbols-outlined text-text-muted text-[18px] absolute left-3 top-1/2 -translate-y-1/2">search</span>
                <input name="q" value="<?= e($search) ?>" type="text" placeholder="Cari NIS, nama santri, kamar..." class="w-full pl-9 pr-3 py-2 rounded-lg bg-surface-pure text-body-default shadow-sm focus:outline-none"/>
            </div>
            <div class="flex flex-wrap items-center gap-space-sm">
                <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-lg bg-surface-pure text-body-default shadow-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                    <?php foreach (['Belum Bayar', 'Menunggak', 'Lunas', 'Data Tidak Lengkap'] as $stOpt): ?>
                        <option value="<?= e($stOpt) ?>" <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="kamar" onchange="this.form.submit()" class="px-3 py-2 rounded-lg bg-surface-pure text-body-default shadow-sm">
                    <option value="all" <?= $kamarFilter === 'all' ? 'selected' : '' ?>>Semua Kamar</option>
                    <?php foreach (['Umar', 'Abu Bakar', 'Ali', 'Utsman', 'Bilal', 'Khadijah'] as $km): ?>
                        <option value="<?= e($km) ?>" <?= $kamarFilter === $km ? 'selected' : '' ?>>Kamar <?= e($km) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-3 py-2 rounded-lg bg-primary-700 text-on-primary font-caption text-caption font-semibold">Filter</button>
            </div>
        </form>

        <form id="batch-simulate-form" method="POST" action="<?= url('/billing/simulate') ?>">
            <?= Auth::csrfField() ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-50/70 text-text-muted font-micro text-micro uppercase tracking-wider">
                            <th class="py-3 px-4 w-10"><input type="checkbox" onchange="toggleAllBillChecks(this)" class="rounded text-primary-700"/></th>
                            <th class="py-3 px-4">Santri &amp; NIS</th>
                            <th class="py-3 px-4">Jenis &amp; Periode</th>
                            <th class="py-3 px-4">Nominal</th>
                            <th class="py-3 px-4">Jatuh Tempo</th>
                            <th class="py-3 px-4">Status Bayar</th>
                            <th class="py-3 px-4">Status Simulasi</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border text-body-default">
                        <?php if (empty($records)): ?>
                            <tr><td colspan="8" class="py-8 text-center text-text-muted">Tidak ada data tagihan yang sesuai filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($records as $row): ?>
                                <?php $canSelect = in_array($row['payment_status'], ['Belum Bayar', 'Menunggak'], true) && empty($row['reminder_id']); ?>
                                <tr class="hover:bg-primary-50/40 transition-colors">
                                    <td class="py-3 px-4">
                                        <?php if ($canSelect): ?>
                                            <input type="checkbox" name="billing_ids[]" value="<?= (int) $row['id'] ?>" onchange="updateBillCount()" class="bill-checkbox rounded text-primary-700"/>
                                        <?php else: ?>
                                            <input type="checkbox" disabled class="rounded opacity-30 cursor-not-allowed"/>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-body-strong text-body-strong text-text-dominant"><?= e($row['student_name']) ?></div>
                                        <div class="font-label-code text-label-code text-text-muted">NIS <?= e($row['student_nis']) ?> • Kamar <?= e($row['kamar'] ?? '-') ?></div>
                                    </td>
                                    <td class="py-3 px-4"><?= e($row['billing_type']) ?> • <?= e($row['period']) ?></td>
                                    <td class="py-3 px-4 font-label-code text-label-code font-semibold <?= $row['amount'] === null ? 'text-critical-600' : 'text-text-dominant' ?>">
                                        <?= e(rupiah($row['amount'])) ?>
                                    </td>
                                    <td class="py-3 px-4 text-text-muted"><?= e(tgl_indo($row['due_date'])) ?></td>
                                    <td class="py-3 px-4"><?php component('status_badge', ['status' => $row['payment_status'], 'label' => $row['payment_status']]); ?></td>
                                    <td class="py-3 px-4 font-caption text-caption">
                                        <?php if ($row['payment_status'] === 'Data Tidak Lengkap'): ?>
                                            <span class="text-critical-600 font-medium inline-flex items-center gap-1"><span class="material-symbols-outlined text-[15px]">block</span>Diblokir Sistem</span>
                                        <?php elseif ($row['payment_status'] === 'Lunas'): ?>
                                            <span class="text-text-muted">Tidak Perlu</span>
                                        <?php elseif (!empty($row['reminder_id'])): ?>
                                            <span class="text-info-600 font-medium inline-flex items-center gap-1"><span class="material-symbols-outlined text-[15px]">mark_chat_read</span>Sudah Disimulasikan</span>
                                        <?php else: ?>
                                            <span class="text-primary-700 font-medium inline-flex items-center gap-1"><span class="material-symbols-outlined text-[15px]">schedule_send</span>Siap Simulasi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <?php if ($row['payment_status'] === 'Data Tidak Lengkap'): ?>
                                                <button type="button" onclick='openIncompleteModal(<?= json_encode($row) ?>)' class="px-3 py-1.5 rounded-lg bg-critical-50 hover:bg-error-container text-critical-600 font-caption text-caption font-semibold">
                                                    Lengkapi
                                                </button>
                                            <?php elseif ($row['payment_status'] === 'Lunas'): ?>
                                                <button type="button" onclick='openReceiptModal(<?= json_encode($row) ?>)' class="px-3 py-1.5 rounded-lg bg-surface-muted hover:bg-primary-50 text-text-dominant font-caption text-caption font-semibold">
                                                    Kwitansi
                                                </button>
                                            <?php else: ?>
                                                <a href="<?= url('/billing?preview=' . (int) $row['id']) ?>" class="px-3 py-1.5 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 font-caption text-caption font-semibold">
                                                    Pratinjau
                                                </a>
                                                <button type="button" onclick='openVerifyPaidModal(<?= json_encode($row) ?>)' class="px-3 py-1.5 rounded-lg bg-success-50 hover:bg-success-600 hover:text-on-primary text-success-600 font-caption text-caption font-semibold transition-colors">
                                                    Verifikasi Lunas
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    <!-- Bottom 2 Columns: Preview Simulation & Verification Audit -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
        <div class="lg:col-span-7 bg-surface-pure rounded-xl p-space-lg shadow-sm flex flex-col justify-between gap-space-md">
            <?php if ($previewRecord): ?>
            <form method="POST" action="<?= url('/billing/simulate') ?>" class="flex flex-col gap-space-md">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="billing_ids[]" value="<?= (int) $previewRecord['id'] ?>"/>
                <div class="flex items-center justify-between gap-space-sm">
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-primary-700 text-[20px]">preview</span>
                        <h2 class="font-headline-sm text-headline-sm text-text-dominant">Pratinjau &amp; Persetujuan Simulasi Pengingat (FR-07)</h2>
                    </div>
                    <span class="px-space-sm py-0.5 rounded-full bg-primary-50 text-primary-700 font-label-code text-label-code">
                        Target: NIS <?= e($previewRecord['student_nis']) ?>
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-space-sm p-space-sm rounded-lg bg-surface-muted">
                    <div><div class="font-micro text-micro uppercase text-text-muted">Santri &amp; Periode</div><div class="font-caption text-caption font-semibold"><?= e($previewRecord['student_name']) ?> • <?= e($previewRecord['period']) ?></div></div>
                    <div><div class="font-micro text-micro uppercase text-text-muted">Nominal</div><div class="font-label-code text-label-code font-bold text-primary-700"><?= e(rupiah($previewRecord['amount'])) ?></div></div>
                    <div><div class="font-micro text-micro uppercase text-text-muted">Jatuh Tempo</div><div class="font-caption text-caption font-semibold"><?= e(tgl_indo($previewRecord['due_date'])) ?></div></div>
                </div>

                <div class="p-space-md rounded-xl bg-primary-50/70 flex flex-col gap-space-xs">
                    <label class="font-caption text-caption font-semibold text-primary-700">Draf Pesan Santun Pesantren (Dapat Disunting):</label>
                    <textarea name="custom_message" rows="3" class="w-full p-2.5 rounded-lg bg-surface-pure border border-primary-100 font-body-default text-body-default text-text-dominant"><?= e("Assalamu'alaikum Akhi/Ukhti {$previewRecord['student_name']}. Tagihan {$previewRecord['billing_type']} ({$previewRecord['period']}) sebesar " . rupiah($previewRecord['amount']) . " jatuh tempo " . tgl_indo($previewRecord['due_date']) . " tercatat belum terkonfirmasi lunas. Pembayaran dapat diserahkan ke Kantor Bendahara (Ust. Hanif) atau rekening resmi BSI Pesantren Al Barokah.") ?></textarea>
                </div>

                <?php if (!empty($previewRecord['reminder_id'])): ?>
                    <div class="flex items-center gap-space-xs px-space-sm py-space-xs rounded-lg bg-info-50 text-info-600 font-caption text-caption">
                        <span class="material-symbols-outlined text-[16px]">info</span>
                        <span>Pencegahan Duplikasi Aktif: Pengingat simulasi untuk periode <?= e($previewRecord['period']) ?> sudah disetujui pada <?= e(waktu_wib($previewRecord['reminder_sent_at'])) ?>.</span>
                    </div>
                <?php elseif ($previewRecord['payment_status'] === 'Data Tidak Lengkap' || $previewRecord['payment_status'] === 'Lunas'): ?>
                    <div class="flex items-center gap-space-xs px-space-sm py-space-xs rounded-lg bg-surface-muted text-text-muted font-caption text-caption">
                        <span class="material-symbols-outlined text-[16px]">block</span>
                        <span>Simulasi pengingat dinonaktifkan karena status tagihan: <?= e($previewRecord['payment_status']) ?>.</span>
                    </div>
                <?php else: ?>
                    <div class="flex items-center justify-end">
                        <button type="submit" class="inline-flex items-center gap-space-xs px-space-md py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary shadow-sm font-body-strong text-body-strong">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            <span>Setujui &amp; Tampilkan di Simulasi Santri (SCR-01)</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-5 bg-surface-pure rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
            <div class="flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-primary-700 text-[20px]">lock</span>
                <h2 class="font-headline-sm text-headline-sm text-text-dominant">Log Verifikasi &amp; Batasan Privasi</h2>
            </div>
            <div class="p-space-md rounded-xl bg-info-50 flex items-start gap-space-sm">
                <span class="material-symbols-outlined text-info-600 text-[20px] shrink-0 mt-0.5">shield_lock</span>
                <p class="font-caption text-caption text-info-600 leading-relaxed">
                    <strong>Akses Terbatas Bendahara:</strong> Rincian nominal per santri ini terkunci eksklusif untuk Ust. Hanif. Lurah &amp; Sekretaris mendapat HTTP 403 bila mencoba mengakses halaman ini.
                </p>
            </div>
            <div class="flex flex-col gap-space-sm">
                <span class="font-micro text-micro uppercase tracking-wider text-text-muted">Aktivitas Keuangan Terbaru</span>
                <?php foreach ($logs as $lg): ?>
                    <div class="flex items-start gap-space-sm p-space-sm rounded-lg bg-surface-muted/70">
                        <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 <?= $lg['severity'] === 'success' ? 'bg-success-600' : 'bg-info-600' ?>"></span>
                        <div class="flex flex-col">
                            <span class="font-caption text-caption text-text-dominant font-medium"><?= e($lg['description']) ?></span>
                            <span class="font-micro text-micro text-text-muted"><?= e(waktu_wib($lg['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Input Data Uji Tagihan -->
<div id="modal-add-billing" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Input Data Uji Tagihan Baru</h3>
            <button type="button" onclick="AIKA.closeModal('modal-add-billing')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <form method="POST" action="<?= url('/billing/store') ?>" class="p-space-lg space-y-space-sm">
            <?= Auth::csrfField() ?>
            <div>
                <label class="block font-caption text-caption font-semibold mb-1">Pilih Santri *</label>
                <select name="student_user_id" required class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border">
                    <?php foreach ($students as $st): ?>
                        <option value="<?= (int) $st['id'] ?>"><?= e($st['name']) ?> (NIS <?= e($st['code_id']) ?> • <?= e($st['kamar']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Jenis Tagihan</label>
                    <input name="billing_type" type="text" value="Syahriah Bulanan" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Periode *</label>
                    <input name="period" type="text" required value="Desember 2026" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Nominal (Rp)</label>
                    <input name="amount" type="number" placeholder="535000 (Kosongkan u/ uji edge case)" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Jatuh Tempo</label>
                    <input name="due_date" type="date" value="2026-12-10" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong">Simpan Data Uji</button>
        </form>
    </div>
</div>

<!-- Modal Lengkapi Data Tidak Lengkap -->
<div id="modal-incomplete-billing" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Lengkapi Data Tagihan (FR-06)</h3>
            <button type="button" onclick="AIKA.closeModal('modal-incomplete-billing')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <form method="POST" action="<?= url('/billing/complete') ?>" class="p-space-lg space-y-space-sm">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="billing_id" id="inc-billing-id"/>
            <div id="inc-student-info" class="font-caption text-caption text-primary-900 font-semibold bg-primary-50 p-2.5 rounded-lg"></div>
            <div>
                <label class="block font-caption text-caption font-semibold mb-1">Nominal Syahriah (Rp) *</label>
                <input name="amount" type="number" required value="535000" min="1000" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
            </div>
            <div>
                <label class="block font-caption text-caption font-semibold mb-1">Tanggal Jatuh Tempo *</label>
                <input name="due_date" type="date" required value="2026-12-10" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border"/>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong">Simpan &amp; Buka Blokir Simulasi</button>
        </form>
    </div>
</div>

<!-- Modal Verifikasi Lunas -->
<div id="modal-verify-paid" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Verifikasi Pelunasan Manual</h3>
            <button type="button" onclick="AIKA.closeModal('modal-verify-paid')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <form method="POST" action="<?= url('/billing/verify') ?>" class="p-space-lg space-y-space-sm">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="billing_id" id="ver-billing-id"/>
            <div id="ver-student-info" class="font-caption text-caption text-primary-900 font-semibold bg-success-50 p-2.5 rounded-lg"></div>
            <div>
                <label class="block font-caption text-caption font-semibold mb-1">Kanal Pembayaran Diterima</label>
                <select name="payment_method" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border">
                    <option>Tunai Kantor Bendahara</option>
                    <option>Transfer BSI Pondok</option>
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-success-600 hover:bg-primary-700 text-on-primary font-body-strong text-body-strong">Sahkan Status Lunas</button>
        </form>
    </div>
</div>

<!-- Modal Kwitansi Digital -->
<div id="modal-receipt" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Kwitansi Digital Syahriah (Simulasi)</h3>
            <button type="button" onclick="AIKA.closeModal('modal-receipt')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">close</span></button>
        </div>
        <div id="receipt-body" class="p-space-lg space-y-3 font-caption text-caption"></div>
    </div>
</div>

<script>
function updateBillCount() {
    const count = document.querySelectorAll('.bill-checkbox:checked').length;
    document.getElementById('selected-count').textContent = count;
}
function toggleAllBillChecks(source) {
    document.querySelectorAll('.bill-checkbox').forEach(cb => { cb.checked = source.checked; });
    updateBillCount();
}
function submitBatchSimulation() {
    const count = document.querySelectorAll('.bill-checkbox:checked').length;
    if (count === 0) {
        AIKA.showToast('Pilih Santri Terlebih Dahulu', 'Centang minimal satu tagihan Belum Bayar atau Menunggak.', 'warning');
        return;
    }
    document.getElementById('batch-simulate-form').submit();
}
function openIncompleteModal(row) {
    document.getElementById('inc-billing-id').value = row.id;
    document.getElementById('inc-student-info').textContent = row.student_name + ' (NIS ' + row.student_nis + ') • ' + row.period;
    AIKA.openModal('modal-incomplete-billing');
}
function openVerifyPaidModal(row) {
    document.getElementById('ver-billing-id').value = row.id;
    document.getElementById('ver-student-info').textContent = row.student_name + ' (NIS ' + row.student_nis + ') • Rp ' + Number(row.amount).toLocaleString('id-ID');
    AIKA.openModal('modal-verify-paid');
}
function openReceiptModal(row) {
    document.getElementById('receipt-body').innerHTML = `
        <div class="p-3 rounded-xl bg-success-50 text-success-600 font-semibold flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">verified</span> LUNAS TERVERIFIKASI
        </div>
        <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-surface-muted">
            <div><span class="text-text-muted">Santri:</span><div class="font-semibold text-text-dominant">${AIKA.escapeHtml(row.student_name)}</div></div>
            <div><span class="text-text-muted">NIS / Kamar:</span><div class="font-label-code">${AIKA.escapeHtml(row.student_nis)} • ${AIKA.escapeHtml(row.kamar || '-')}</div></div>
            <div><span class="text-text-muted">Tagihan:</span><div class="font-semibold">${AIKA.escapeHtml(row.billing_type)} (${AIKA.escapeHtml(row.period)})</div></div>
            <div><span class="text-text-muted">Nominal:</span><div class="font-label-code font-bold text-primary-700">Rp ${Number(row.amount).toLocaleString('id-ID')}</div></div>
            <div><span class="text-text-muted">Metode:</span><div>${AIKA.escapeHtml(row.payment_method || 'Tunai/Transfer')}</div></div>
            <div><span class="text-text-muted">Verifikator:</span><div>${AIKA.escapeHtml(row.verifier_name || 'Ust. Hanif')}</div></div>
        </div>
    `;
    AIKA.openModal('modal-receipt');
}
</script>
