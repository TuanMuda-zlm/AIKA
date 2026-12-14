<?php
$user = $currentUser;
$isBendahara = $user['role'] === 'bendahara';
?>
<div class="flex flex-col w-full space-y-space-lg">
    <?php component('simulation_banner', [
        'badge' => '[MODE SIMULASI PROTOTIPE]',
        'title' => 'Meja Disposisi & Resolusi Eskalasi Santri (SCR-06)',
        'desc' => 'Respon eskalasi dikirim langsung ke akun mobile santri (SCR-01) dan dapat disimpan sebagai draf pembaruan SOP resmi (SCR-03) untuk menutup celah informasi.',
        'rightText' => 'Zero-Hallucination Safe',
    ]); ?>

    <!-- Page Title -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-primary-900 tracking-tight">Manajemen Eskalasi &amp; Tiket Santri</h1>
            <p class="font-body-default text-body-default text-text-muted mt-1">
                Tindak lanjuti pertanyaan santri di luar korpus dokumen SOP aktif, pengajuan izin mendesak, dan konsultasi privat.
            </p>
        </div>
    </div>

    <!-- 4 KPI Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-md">
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex items-center justify-between">
            <div><div class="font-micro text-micro uppercase text-text-muted">Antrean Aktif</div><div class="font-headline-lg text-headline-lg text-primary-900 mt-1"><?= $counts['all_open'] ?> <span class="text-body-default text-text-muted font-normal">Tiket</span></div></div>
            <div class="w-10 h-10 rounded-lg bg-warning-50 text-warning-600 flex items-center justify-center"><span class="material-symbols-outlined">inbox</span></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex items-center justify-between">
            <div><div class="font-micro text-micro uppercase text-text-muted">Disposisi Lurah</div><div class="font-headline-lg text-headline-lg text-primary-900 mt-1"><?= $counts['lurah'] ?> <span class="text-body-default text-text-muted font-normal">Tiket</span></div></div>
            <div class="w-10 h-10 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center"><span class="material-symbols-outlined">approval</span></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex items-center justify-between">
            <div><div class="font-micro text-micro uppercase text-text-muted">Privat Bendahara</div><div class="font-headline-lg text-headline-lg text-primary-900 mt-1"><?= $counts['bendahara'] ?> <span class="text-body-default text-text-muted font-normal">Privat</span></div></div>
            <div class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed-variant flex items-center justify-center"><span class="material-symbols-outlined">lock</span></div>
        </div>
        <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex items-center justify-between">
            <div><div class="font-micro text-micro uppercase text-text-muted">Selesai Ditangani</div><div class="font-headline-lg text-headline-lg text-success-600 mt-1"><?= $counts['resolved'] ?> <span class="text-body-default text-text-muted font-normal">Tiket</span></div></div>
            <div class="w-10 h-10 rounded-lg bg-success-50 text-success-600 flex items-center justify-center"><span class="material-symbols-outlined">fact_check</span></div>
        </div>
    </div>

    <!-- Search & Filter Tabs -->
    <form method="GET" action="<?= url('/escalations') ?>" class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-md">
        <input type="hidden" name="tab" value="<?= e($tab) ?>"/>
        <div class="relative flex-1 max-w-md">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[20px]">search</span>
            <input name="q" value="<?= e($search) ?>" type="text" placeholder="Cari nomor tiket, santri, atau isi pertanyaan..." class="w-full pl-10 pr-4 py-2 bg-surface-muted rounded-lg text-body-default focus:bg-surface-pure focus:outline-none"/>
        </div>
        <div class="flex items-center gap-space-xs overflow-x-auto no-scrollbar">
            <?php
            $tabs = [
                'all' => ['label' => 'Semua Aktif', 'count' => $counts['all_open']],
                'lurah' => ['label' => 'Meja Lurah', 'count' => $counts['lurah']],
                'sekretaris' => ['label' => 'Sekretariat', 'count' => $counts['sekretaris']],
                'bendahara' => ['label' => 'Bendahara', 'count' => $counts['bendahara']],
                'resolved' => ['label' => 'Riwayat Selesai', 'count' => $counts['resolved']],
            ];
            ?>
            <?php foreach ($tabs as $tKey => $tInfo): ?>
                <a href="<?= url('/escalations?tab=' . $tKey) ?>"
                   class="px-space-md py-1.5 rounded-full font-caption text-caption flex items-center gap-1.5 shrink-0 transition-colors <?= $tab === $tKey ? 'bg-primary-700 text-on-primary font-semibold' : 'bg-surface-muted hover:bg-primary-50 text-text-dominant' ?>">
                    <span><?= e($tInfo['label']) ?></span>
                    <span class="font-label-code text-[11px] opacity-80">(<?= $tInfo['count'] ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>
    </form>

    <!-- Main Split Layout: Ticket Queue (7 cols) & Resolution Drawer (5 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
        <div class="lg:col-span-7 flex flex-col space-y-space-md">
            <?php if (empty($tickets)): ?>
                <div class="bg-surface-pure rounded-xl p-space-xl text-center font-body-default text-text-muted shadow-sm">
                    Tidak ada tiket eskalasi pada kategori ini.
                </div>
            <?php else: ?>
                <?php foreach ($tickets as $tk): ?>
                    <?php
                    $isFinLocked = ($tk['category'] === 'finansial' && !$isBendahara);
                    $isSelected = $activeTicket && (int) $activeTicket['id'] === (int) $tk['id'];
                    $borderClass = $tk['priority'] === 'urgent' ? 'border-l-critical-600' : ($tk['category'] === 'finansial' ? 'border-l-secondary-fixed-dim' : 'border-l-info-600');
                    ?>
                    <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border-l-4 <?= $borderClass ?> <?= $isSelected ? 'ring-2 ring-primary-700' : '' ?> transition-all">
                        <div class="flex items-start justify-between gap-space-sm mb-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-label-code text-label-code font-bold text-primary-700 bg-primary-50 px-2 py-0.5 rounded"><?= e($tk['ticket_code']) ?></span>
                                <?php if ($tk['priority'] === 'urgent'): ?>
                                    <span class="font-micro text-micro bg-critical-50 text-critical-600 px-2 py-0.5 rounded-full font-bold uppercase">Mendesak</span>
                                <?php endif; ?>
                                <span class="font-micro text-micro bg-surface-muted text-text-muted px-2 py-0.5 rounded-full uppercase"><?= e($tk['category']) ?></span>
                                <?php if ($tk['category'] === 'finansial'): ?>
                                    <span class="font-micro text-micro bg-secondary-fixed text-on-secondary-fixed-variant px-2 py-0.5 rounded-full font-bold flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">lock</span> Khusus Bendahara
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span class="font-caption text-caption text-text-muted shrink-0"><?= e(waktu_wib($tk['created_at'])) ?></span>
                        </div>

                        <div class="flex items-center gap-2 my-2">
                            <div class="w-7 h-7 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center text-xs font-bold">
                                <?= $isFinLocked ? '<span class="material-symbols-outlined text-[14px]">shield</span>' : e(initials((string) $tk['student_name'])) ?>
                            </div>
                            <div class="font-body-strong text-caption">
                                <?= $isFinLocked ? '[Santri Privat Terenkripsi]' : e($tk['student_name']) ?>
                                <span class="text-text-muted font-normal">• NIS <?= e($tk['student_nis']) ?><?= !$isFinLocked ? ' • Kamar ' . e($tk['kamar'] ?? '-') : '' ?></span>
                            </div>
                        </div>

                        <?php if ($isFinLocked): ?>
                            <div class="bg-surface-muted/60 rounded-lg p-space-sm my-2 flex items-center justify-between">
                                <p class="font-caption text-caption text-text-muted italic flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px]">visibility_off</span>
                                    Isi permohonan finansial/syahriah disembunyikan dari non-Bendahara sesuai adab privasi.
                                </p>
                                <span class="font-label-code text-micro text-secondary font-bold">Terkunci</span>
                            </div>
                        <?php else: ?>
                            <div class="bg-surface-muted rounded-lg p-space-sm my-2">
                                <p class="font-body-default text-body-default text-text-dominant">“<?= e($tk['question_text']) ?>”</p>
                            </div>
                            <?php if (!empty($tk['official_reply'])): ?>
                                <div class="bg-success-50 rounded-lg p-space-sm my-2">
                                    <div class="font-micro text-micro text-success-600 font-bold uppercase">Balasan Resmi (<?= e($tk['resolver_name'] ?? 'Pengurus') ?>):</div>
                                    <p class="font-caption text-caption text-primary-900 mt-0.5"><?= e($tk['official_reply']) ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="flex items-center justify-between pt-2">
                                <span class="font-caption text-caption text-text-muted">Ditugaskan ke: <strong class="text-primary-700"><?= e(ucfirst((string) $tk['assigned_role'])) ?></strong></span>
                                <a href="<?= url('/escalations?tab=' . $tab . '&ticket=' . (int) $tk['id']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-caption text-caption font-semibold">
                                    <span><?= $tk['status'] === 'resolved' ? 'Lihat Detail' : 'Buka Panel Disposisi' ?></span>
                                    <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- RIGHT COLUMN: Active Ticket Resolution Drawer -->
        <div class="lg:col-span-5 flex flex-col space-y-space-md">
            <?php if ($activeTicket): ?>
            <div class="bg-surface-pure rounded-xl p-space-lg shadow-md flex flex-col space-y-space-md relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-primary-700"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-label-code text-label-code font-bold text-primary-700 bg-primary-50 px-2 py-0.5 rounded">Tiket <?= e($activeTicket['ticket_code']) ?></span>
                        <h2 class="font-headline-sm text-headline-sm text-primary-900 mt-1">Disposisi Resmi Pengurus</h2>
                    </div>
                    <?php component('status_badge', ['status' => $activeTicket['status'], 'label' => ucfirst((string) $activeTicket['status'])]); ?>
                </div>

                <div class="bg-surface-muted rounded-xl p-space-md space-y-2">
                    <div class="font-caption text-caption font-semibold text-primary-700"><?= e($activeTicket['student_name']) ?> (NIS <?= e($activeTicket['student_nis']) ?>):</div>
                    <p class="font-body-default text-body-default text-text-dominant">“<?= e($activeTicket['question_text']) ?>”</p>
                    <?php if (!empty($activeTicket['ai_detection_note'])): ?>
                        <div class="p-2 rounded bg-accent-gold-100/60 font-caption text-micro text-accent-gold-700">
                            <strong>Deteksi AIKA:</strong> <?= e($activeTicket['ai_detection_note']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <form method="POST" action="<?= url('/escalations/resolve') ?>" class="flex flex-col space-y-space-sm">
                    <?= Auth::csrfField() ?>
                    <input type="hidden" name="ticket_id" value="<?= (int) $activeTicket['id'] ?>"/>

                    <div>
                        <label class="block font-caption text-caption font-semibold mb-1.5">Template Cepat Adab Respon:</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" onclick="applyPresetReply('approve')" class="px-2.5 py-2 rounded-lg bg-primary-100 hover:bg-primary-700 hover:text-on-primary text-primary-900 font-caption text-caption font-semibold transition-colors">Beri Izin / Setujui</button>
                            <button type="button" onclick="applyPresetReply('reject')" class="px-2.5 py-2 rounded-lg bg-surface-muted hover:bg-critical-50 hover:text-critical-600 font-caption text-caption font-semibold transition-colors">Tolak Santun</button>
                        </div>
                    </div>

                    <div>
                        <label class="block font-caption text-caption font-semibold mb-1">Draf Respon Resmi ke Santri:</label>
                        <textarea id="official-reply-textarea" name="official_reply" rows="4" required placeholder="Tulis jawaban resmi dengan adab pesantren..."
                                  class="w-full p-space-sm rounded-lg bg-surface-muted border border-surface-border font-body-default text-body-default focus:bg-surface-pure focus:outline-none"><?= e($activeTicket['official_reply'] ?? "Wa'alaikumussalam wr. wb. Akhi/Ukhti {$activeTicket['student_name']}, menindaklanjuti permohonan Anda pada tiket {$activeTicket['ticket_code']}, pengurus pondok memutuskan...") ?></textarea>
                    </div>

                    <label class="bg-primary-50 p-space-sm rounded-lg flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="sync_to_sop_draft" value="1" class="mt-0.5 rounded text-primary-700"/>
                        <span class="font-caption text-caption text-primary-900">
                            <strong>Simpan sebagai Draf Pembaruan SOP (SCR-03)</strong>
                            <span class="block text-micro text-text-muted">Agar pertanyaan serupa selanjutnya bisa dijawab otomatis oleh AIKA setelah disahkan.</span>
                        </span>
                    </label>

                    <button type="submit" name="action_type" value="reply" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                        <span>Kirim Jawaban Resmi ke Akun Santri (SCR-01)</span>
                    </button>
                </form>

                <!-- Reassign form -->
                <form method="POST" action="<?= url('/escalations/resolve') ?>" class="pt-2 border-t border-surface-border flex items-center gap-2">
                    <?= Auth::csrfField() ?>
                    <input type="hidden" name="ticket_id" value="<?= (int) $activeTicket['id'] ?>"/>
                    <input type="hidden" name="action_type" value="reassign"/>
                    <select name="assigned_role" class="flex-1 px-3 py-1.5 rounded-lg bg-surface-muted text-caption">
                        <option value="lurah">Alihkan ke Lurah Pondok</option>
                        <option value="sekretaris">Alihkan ke Sekretariat</option>
                        <option value="bendahara">Alihkan ke Bendahara</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-surface-muted hover:bg-primary-50 text-text-dominant font-caption text-caption font-semibold">Alihkan</button>
                </form>
            </div>
            <?php else: ?>
                <div class="bg-surface-pure rounded-xl p-space-lg shadow-sm text-center font-caption text-caption text-text-muted">
                    Pilih tiket di sebelah kiri untuk menindaklanjuti atau melihat detailnya.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function applyPresetReply(type) {
    const ta = document.getElementById('official-reply-textarea');
    if (!ta) return;
    if (type === 'approve') {
        ta.value = "Wa'alaikumussalam wr. wb. Permohonan Anda DISETUJUI dengan catatan tetap menjaga ketertiban dan adab pesantren. Silakan mengambil surat izin/konfirmasi resmi di meja piket Sekretariat.";
    } else {
        ta.value = "Wa'alaikumussalam wr. wb. Afwan, untuk saat ini permohonan tersebut belum dapat kami setujui demi menjaga ketertiban jadwal pesantren. Silakan berkonsultasi langsung dengan pembina kamar atau Lurah Pondok apabila ada keadaan darurat.";
    }
}
</script>
