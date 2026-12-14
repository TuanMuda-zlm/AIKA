<?php
$user = $currentUser;
$isBendahara = $user['role'] === 'bendahara';
?>
<div class="flex flex-col w-full space-y-space-lg">
    <!-- 1. SIMULATION BANNER -->
    <?php component('simulation_banner', [
        'badge' => '[MODE SIMULASI PROTOTIPE]',
        'title' => 'Data terhubung ke korpus dokumen uji Al Barokah Nov 2026.',
        'desc' => 'Pesan notifikasi santri dan pengingat piket tersimulasi di database lokal MySQL Laragon dan <strong>tidak mengirimkan pesan WhatsApp nyata</strong> ke nomor wali/santri.',
        'rightText' => 'Role Aktif: ' . $user['name'] . ' (' . $user['sub_role_label'] . ')',
    ]); ?>

    <!-- 2. WELCOME HEADER & ACTION STRIP -->
    <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-space-md pb-space-xs">
        <div class="flex flex-col">
            <div class="flex items-center gap-2 mb-1">
                <span class="font-label-code text-label-code text-primary-600 font-semibold uppercase tracking-widest">Portal Manajemen AIKA</span>
                <span class="text-text-muted">•</span>
                <span class="font-caption text-caption text-text-muted">Pondok Pesantren Al Barokah</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg text-primary-900 tracking-tight">
                Assalamu'alaikum, <?= e($user['name']) ?>
            </h1>
            <p class="font-body-default text-body-default text-text-muted mt-1 max-w-3xl">
                Ringkasan tata kelola pengetahuan pesantren, audit <em class="italic">zero-hallucination</em> jawaban santri, sinkronisasi jadwal, dan tindak lanjut eskalasi resmi per hari ini.
            </p>
        </div>
        <div class="flex items-center flex-wrap gap-space-sm shrink-0">
            <?php $gOk = !empty($geminiStatus['ok']); ?>
            <div title="<?= e($geminiStatus['message'] ?? '') ?>"
                 class="flex items-center gap-1.5 px-space-sm py-2 rounded-lg text-caption font-semibold shadow-sm <?= $gOk ? 'bg-success-50 text-success-600' : 'bg-warning-50 text-warning-600' ?>">
                <span class="w-2 h-2 rounded-full <?= $gOk ? 'bg-success-600' : 'bg-warning-600' ?>"></span>
                <span>Gemini API: <?= e($geminiStatus['status_label'] ?? 'Offline') ?></span>
                <?php if ($gOk && !empty($geminiStatus['model'])): ?>
                    <span class="font-label-code text-micro opacity-75">(<?= e($geminiStatus['model']) ?>)</span>
                <?php endif; ?>
            </div>
            <a href="<?= url('/dashboard/export-logs') ?>" class="flex items-center gap-1.5 px-space-md py-2 rounded-lg bg-surface-pure text-text-dominant font-body-strong text-body-strong shadow-sm hover:bg-surface-container transition-all">
                <span class="material-symbols-outlined text-[18px] text-text-muted">download</span>
                <span>Export Log CSV</span>
            </a>
            <?php if (in_array($user['role'], ['lurah', 'sekretaris'], true)): ?>
                <a href="<?= url('/documents#upload-modal-preview') ?>" class="flex items-center gap-2 px-space-md py-2 rounded-lg bg-primary-700 text-on-primary font-body-strong text-body-strong shadow-sm hover:bg-primary-600 transition-all">
                    <span class="material-symbols-outlined text-[20px]">upload_file</span>
                    <span>Perbarui Korpus Pengetahuan</span>
                </a>
            <?php else: ?>
                <a href="<?= url('/billing') ?>" class="flex items-center gap-2 px-space-md py-2 rounded-lg bg-primary-700 text-on-primary font-body-strong text-body-strong shadow-sm hover:bg-primary-600 transition-all">
                    <span class="material-symbols-outlined text-[20px]">payments</span>
                    <span>Kelola Syahriah &amp; Pengingat</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3. METRIC CARDS (4 Grid High Contrast) -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-md">
        <!-- Card 1: Dokumen Resmi Aktif -->
        <a href="<?= url('/documents') ?>" class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">verified_user</span>
                </div>
                <span class="inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-success-600"></span>Terverifikasi
                </span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2">
                    <span class="font-headline-lg text-headline-lg font-bold text-text-dominant tracking-tight"><?= $activeDocsCount ?></span>
                    <span class="font-body-default text-body-default text-text-muted">Dokumen Rujukan</span>
                </div>
                <p class="font-caption text-caption text-text-muted mt-1">
                    <?= $pendingDocsCount ?> menunggu pengesahan, <?= $archivedDocsCount ?> diarsipkan otomatis.
                </p>
            </div>
            <div class="mt-space-md pt-2 flex items-center justify-between text-primary-700 font-micro text-micro uppercase tracking-wider font-semibold">
                <span>Korpus Aktif 2026/2027</span>
                <span class="material-symbols-outlined text-[16px] group-hover:translate-x-0.5 transition-transform">arrow_forward</span>
            </div>
        </a>

        <!-- Card 2: Jadwal & Agenda Terbit -->
        <a href="<?= url('/schedules') ?>" class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-info-50 text-info-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">calendar_month</span>
                </div>
                <span class="inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-info-50 text-info-600 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-info-600"></span>Tersinkron
                </span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2">
                    <span class="font-headline-lg text-headline-lg font-bold text-text-dominant tracking-tight"><?= $activeDivisionsCount ?></span>
                    <span class="font-body-default text-body-default text-text-muted">Divisi Aktif</span>
                </div>
                <p class="font-caption text-caption text-text-muted mt-1">
                    <?= $indexedSchedulesCount ?> agenda kegiatan harian, pengajian &amp; mujahadah terindeks.
                </p>
            </div>
            <div class="mt-space-md pt-2 flex items-center justify-between text-info-600 font-micro text-micro uppercase tracking-wider font-semibold">
                <span>Lihat Jadwal Terintegrasi</span>
                <span class="material-symbols-outlined text-[16px] group-hover:translate-x-0.5 transition-transform">arrow_forward</span>
            </div>
        </a>

        <!-- Card 3: Tiket Eskalasi -->
        <a href="<?= url('/escalations') ?>" class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-warning-50 text-warning-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">contact_support</span>
                </div>
                <span class="inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-warning-50 text-warning-600 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-warning-600"></span>Perlu Tanggapan
                </span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2">
                    <span class="font-headline-lg text-headline-lg font-bold text-text-dominant tracking-tight"><?= $openTicketsCount ?></span>
                    <span class="font-body-default text-body-default text-text-muted">Tiket Terbuka</span>
                </div>
                <p class="font-caption text-caption text-text-muted mt-1">
                    <strong class="text-warning-600 font-semibold"><?= $urgentTicketsCount ?> mendesak</strong> menunggu disposisi resmi pengurus.
                </p>
            </div>
            <div class="mt-space-md pt-2 flex items-center justify-between text-warning-600 font-micro text-micro uppercase tracking-wider font-semibold">
                <span>Buka Panel Eskalasi</span>
                <span class="material-symbols-outlined text-[16px] group-hover:translate-x-0.5 transition-transform">arrow_forward</span>
            </div>
        </a>

        <!-- Card 4: Role-Partitioned Privacy (Kepatuhan Syahriah) -->
        <?php if ($isBendahara): ?>
            <a href="<?= url('/billing') ?>" class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
                <div class="flex items-start justify-between">
                    <div class="w-10 h-10 rounded-lg bg-accent-gold-100 text-accent-gold-700 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[22px]">account_balance_wallet</span>
                    </div>
                    <span class="inline-flex items-center gap-1 font-micro text-micro uppercase tracking-wider px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-bold">
                        Akses Bendahara
                    </span>
                </div>
                <div class="mt-space-md">
                    <div class="flex items-baseline gap-2">
                        <span class="font-headline-lg text-headline-lg font-bold text-primary-900"><?= $compliancePct ?>%</span>
                        <span class="font-body-default text-body-default text-text-muted">Lunas (<?= $paidBills ?>/<?= $totalBills ?>)</span>
                    </div>
                    <p class="font-caption text-caption text-text-muted mt-1">Klik untuk kelola tagihan dan kirim simulasi pengingat santun.</p>
                </div>
                <div class="mt-space-md pt-2 flex items-center justify-between text-accent-gold-700 font-micro text-micro uppercase tracking-wider font-semibold">
                    <span>Buka Modul Syahriah</span>
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </div>
            </a>
        <?php else: ?>
            <div class="bg-surface-container rounded-xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div class="w-10 h-10 rounded-lg bg-surface-pure text-text-muted flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">lock</span>
                    </div>
                    <span class="inline-flex items-center gap-1 font-micro text-micro uppercase tracking-wider px-2 py-0.5 rounded-full bg-surface-pure text-text-muted font-bold shadow-sm">
                        Privasi Terjaga
                    </span>
                </div>
                <div class="mt-space-md">
                    <div class="flex items-baseline gap-2">
                        <span class="font-subheading text-subheading font-bold text-primary-900">Akses Dibatasi</span>
                    </div>
                    <p class="font-caption text-caption text-text-muted mt-1">
                        <?php if ($user['role'] === 'lurah'): ?>
                            <strong>Kepatuhan Syahriah: <?= $compliancePct ?>% Terdata</strong>. Rincian nominal individu dikunci demi adab &amp; privasi finansial.
                        <?php else: ?>
                            Data rincian tagihan &amp; nominal santri dikunci eksklusif untuk Bendahara Pondok.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="mt-space-md pt-2 flex items-center justify-between text-text-muted font-caption text-caption">
                    <span class="italic">Hubungi Ust. Hanif (Bendahara)</span>
                    <span class="material-symbols-outlined text-[16px]">shield</span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. MAIN SPLIT WORKSPACE (62% Left, 38% Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
        <!-- LEFT COLUMN -->
        <div class="lg:col-span-7 xl:col-span-8 flex flex-col space-y-space-md">
            <div class="bg-surface-pure rounded-xl p-space-lg shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-md">
                    <div class="flex flex-col">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-success-600 animate-ping"></span>
                            <h2 class="font-headline-sm text-headline-sm text-primary-900 tracking-tight">
                                Monitoring Pertanyaan Santri &amp; Log Rujukan
                            </h2>
                        </div>
                        <p class="font-caption text-caption text-text-muted mt-0.5">
                            Audit <em class="italic">Zero-Hallucination</em>: Memastikan seluruh jawaban bot didasarkan pada dokumen sah atau dialihkan ke pengurus.
                        </p>
                    </div>
                    <a href="<?= url('/dashboard') ?>" class="font-label-code text-label-code text-primary-700 bg-primary-50 px-2.5 py-1 rounded flex items-center gap-1 shrink-0">
                        <span class="material-symbols-outlined text-[15px]">sync</span>
                        <span>Live Feed</span>
                    </a>
                </div>

                <!-- Filter Pill Chips -->
                <div class="flex items-center gap-space-xs overflow-x-auto pb-space-sm no-scrollbar">
                    <?php
                    $filters = [
                        'all' => 'Semua Aliran',
                        'verified' => 'Terjawab Sahih',
                        'escalated' => 'Eskalasi / Tidak Ditemukan',
                        'financial' => 'Dialihkan Bendahara',
                    ];
                    ?>
                    <?php foreach ($filters as $fKey => $fLabel): ?>
                        <a href="<?= url('/dashboard?filter=' . $fKey) ?>"
                           class="px-space-sm py-1 rounded-full font-caption text-caption shrink-0 transition-colors <?= $streamFilter === $fKey ? 'bg-primary-700 text-on-primary font-semibold' : 'bg-surface-muted text-text-muted hover:bg-surface-container' ?>">
                            <?= e($fLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Question Stream List -->
                <div class="flex flex-col divide-y divide-surface-muted mt-space-sm">
                    <?php if (empty($questionStream)): ?>
                        <div class="py-space-xl text-center font-caption text-caption text-text-muted">Belum ada pertanyaan santri pada filter ini.</div>
                    <?php else: ?>
                        <?php foreach ($questionStream as $item): ?>
                            <?php $isFinPrivate = $item['answer_status'] === 'financial_private'; ?>
                            <div class="py-space-md flex flex-col space-y-2 p-2 rounded-lg transition-colors <?= $item['answer_status'] === 'escalated' ? 'bg-warning-50/50' : 'hover:bg-surface-muted/40' ?>">
                                <div class="flex items-start justify-between gap-space-sm">
                                    <div class="flex items-start gap-space-sm">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 text-[13px] font-bold <?= $isFinPrivate ? 'bg-surface-muted text-text-muted' : 'bg-primary-50 text-primary-700' ?>">
                                            <?= $isFinPrivate && !$isBendahara ? '<span class="material-symbols-outlined text-[18px]">shield_person</span>' : e(initials((string) $item['student_name'])) ?>
                                        </div>
                                        <div class="flex flex-col">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-body-strong text-body-strong text-text-dominant">
                                                    <?= ($isFinPrivate && !$isBendahara) ? '[Santri Privat Terenkripsi]' : e($item['student_name']) ?>
                                                </span>
                                                <span class="font-label-code text-label-code text-text-muted bg-surface-muted px-1.5 py-0.5 rounded">
                                                    <?= ($isFinPrivate && !$isBendahara) ? 'Jalur Khusus Bendahara' : 'NIS ' . e($item['student_nis']) . ' • Kamar ' . e($item['kamar'] ?? '-') ?>
                                                </span>
                                            </div>
                                            <p class="font-body-default text-body-default text-text-dominant mt-1 <?= $isFinPrivate ? 'italic text-text-muted' : '' ?>">
                                                "<?= ($isFinPrivate && !$isBendahara) ? 'Permohonan/pertanyaan finansial pribadi santri (disembunyikan dari non-Bendahara).' : e($item['message']) ?>"
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end shrink-0">
                                        <span class="font-label-code text-label-code text-text-muted"><?= e(waktu_wib($item['created_at'])) ?></span>
                                        <?php if ($isFinPrivate): ?>
                                            <span class="mt-1 inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-surface-muted text-text-muted font-semibold">
                                                <span class="material-symbols-outlined text-[14px]">lock</span> Privat Bendahara
                                            </span>
                                        <?php elseif ($item['answer_status'] === 'escalated' || $item['answer_status'] === 'not_found'): ?>
                                            <span class="mt-1 inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-critical-50 text-critical-600 font-bold">
                                                <span class="material-symbols-outlined text-[14px]">help_center</span> Tidak Ada di Sumber
                                            </span>
                                        <?php else: ?>
                                            <span class="mt-1 inline-flex items-center gap-1 font-caption text-caption px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-semibold">
                                                <span class="material-symbols-outlined text-[14px]">check_circle</span> <?= (int) $item['confidence_score'] ?>% Rujukan Sahih
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($item['doc_title'])): ?>
                                    <div class="ml-11 bg-primary-50 rounded-lg p-space-sm flex items-center justify-between text-primary-900">
                                        <div class="flex items-center gap-2">
                                            <span class="material-symbols-outlined text-primary-700 text-[18px]">menu_book</span>
                                            <div class="flex flex-col">
                                                <span class="font-caption text-caption font-semibold"><?= e($item['doc_title']) ?></span>
                                                <span class="font-label-code text-label-code text-primary-700"><?= e($item['chapter_ref'] ?? 'Dokumen Aktif') ?></span>
                                            </div>
                                        </div>
                                        <a href="<?= url('/documents/download?id=' . (int) $item['matched_document_id']) ?>" target="_blank" class="text-primary-700 hover:text-primary-900 font-caption text-caption font-semibold flex items-center gap-0.5">
                                            <span>PDF</span>
                                            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div class="lg:col-span-5 xl:col-span-4 flex flex-col space-y-space-md">
            <!-- Status Korpus Dokumen -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col">
                <div class="flex items-center justify-between pb-space-sm">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary-700 text-[20px]">library_books</span>
                        <h3 class="font-subheading text-subheading font-bold text-text-dominant">Status Korpus Dokumen</h3>
                    </div>
                    <span class="font-label-code text-label-code text-success-600 bg-success-50 px-2 py-0.5 rounded font-semibold"><?= $activeDocsCount ?> Aktif</span>
                </div>
                <div class="flex flex-col space-y-space-sm mt-space-sm">
                    <?php foreach ($corpusDocs as $doc): ?>
                        <div class="p-space-sm rounded-lg flex flex-col gap-1 <?= $doc['status'] === 'pending_approval' ? 'bg-warning-50/70' : 'bg-surface-muted' ?>">
                            <div class="flex items-start justify-between gap-1">
                                <span class="font-body-strong text-caption leading-snug <?= $doc['status'] === 'pending_approval' ? 'text-warning-600' : 'text-primary-900' ?>">
                                    <?= e($doc['title']) ?>
                                </span>
                                <?php if ($doc['status'] === 'active'): ?>
                                    <span class="material-symbols-outlined text-success-600 text-[18px] shrink-0">check_circle</span>
                                <?php else: ?>
                                    <span class="font-micro text-micro bg-warning-600 text-on-error px-1.5 py-0.5 rounded font-bold uppercase shrink-0">Tinjauan</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-2 font-caption text-micro text-text-muted">
                                <span class="font-label-code font-semibold text-primary-700">v<?= e($doc['version']) ?></span>
                                <span>•</span>
                                <span><?= (int) $doc['page_count'] ?> Hal PDF</span>
                                <span>•</span>
                                <span><?= e($doc['approver_name'] ?? 'Menunggu Lurah') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= url('/documents') ?>" class="mt-space-md pt-2 flex items-center justify-between text-primary-700 hover:text-primary-900 font-body-strong text-body-strong transition-colors">
                    <span>Kelola Semua Dokumen &amp; SOP</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
            </div>

            <!-- Live Prompt Tester (Test Grounded RAG) -->
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-info-600 text-[20px]">terminal</span>
                    <h3 class="font-subheading text-subheading font-bold text-text-dominant">Simulasi Uji Pertanyaan</h3>
                </div>
                <p class="font-caption text-caption text-text-muted">Verifikasi langsung penalaran korpus dokumen aktif tanpa harus membuka akun santri.</p>
                <form method="GET" action="<?= url('/dashboard') ?>" class="flex gap-2">
                    <input name="test_prompt" type="text" value="<?= e($testPromptQuery) ?>" placeholder="Uji pertanyaan (misal: jam kunjungan wali)..."
                           class="flex-1 px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-caption focus:bg-surface-pure focus:outline-none"/>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-caption text-caption font-semibold">Uji</button>
                </form>
                <?php if ($testPromptResult): ?>
                    <div class="p-space-sm rounded-xl bg-primary-50 border border-primary-100 flex flex-col gap-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-code text-micro font-bold <?= $testPromptResult['answer_status'] === 'verified' ? 'text-success-600' : 'text-warning-600' ?>">
                                <?= $testPromptResult['answer_status'] === 'verified' ? 'TERVERIFIKASI (' . (int) $testPromptResult['confidence_score'] . '%)' : 'TIDAK ADA DI SUMBER' ?>
                            </span>
                            <?php if (!empty($testPromptResult['doc'])): ?>
                                <span class="font-label-code text-micro text-primary-700"><?= e($testPromptResult['doc']['title']) ?> v<?= e($testPromptResult['doc']['version']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="font-caption text-caption text-text-dominant"><?= e($testPromptResult['message']) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Infobox Adab & Akurasi -->
            <div class="bg-primary-50 rounded-xl p-space-md text-primary-900 flex flex-col gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary-700 text-[20px]">auto_stories</span>
                    <span class="font-body-strong text-body-strong">Adab &amp; Akurasi AIKA</span>
                </div>
                <p class="font-caption text-caption leading-relaxed text-text-dominant">
                    "Setiap informasi pesantren yang disampaikan AIKA adalah amanah ilmiah. Jika dasar hukum atau SOP belum tertulis, sistem dilarang menebak dan wajib membuka tiket eskalasi ke Lurah Pondok."
                </p>
            </div>
        </div>
    </div>
</div>
