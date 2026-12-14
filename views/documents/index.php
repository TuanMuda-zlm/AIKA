<?php
$user = $currentUser;
$canManage = in_array($user['role'], ['lurah', 'sekretaris'], true);
$isLurah = $user['role'] === 'lurah';
?>
<div class="flex flex-col w-full space-y-space-lg">
    <?php component('simulation_banner', [
        'badge' => '[MODE SIMULASI PROTOTIPE]',
        'title' => 'Sistem Manajemen Korpus Rujukan AIKA Al Barokah',
        'desc' => 'Dokumen berstatus <strong>Aktif</strong> otomatis diindeks sebagai sumber jawaban santri berprinsip <em>zero-hallucination</em>. Versi usang otomatis terkunci agar tidak terjadi rujukan ganda.',
        'rightText' => 'Audit Enforced: 100% Sahih',
    ]); ?>

    <!-- Header & Primary Actions -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg">
        <div class="flex flex-col max-w-3xl">
            <div class="flex items-center gap-space-xs mb-1 text-primary-700">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span class="font-micro text-micro uppercase tracking-wider font-bold">Kewenangan: Sekretariat Pondok &amp; Pengesahan Lurah</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg text-text-dominant tracking-tight">Manajemen Dokumen &amp; Korpus Rujukan AIKA</h1>
            <p class="font-body-default text-body-default text-text-muted mt-1">
                Kelola berkas acuan resmi, siklus versi SOP, tanggal efektif, dan pembagian otoritas pengesahan santri putra-putri Al Barokah.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-space-sm shrink-0">
            <form method="POST" action="<?= url('/documents/sync') ?>">
                <?= Auth::csrfField() ?>
                <button type="submit" class="group flex items-center gap-space-xs px-space-md py-2.5 rounded-lg bg-surface-pure text-text-dominant shadow-sm hover:bg-primary-50 transition-all">
                    <span class="material-symbols-outlined text-primary-700 text-[20px]">sync</span>
                    <span class="font-body-strong text-body-strong">Sinkronisasi Korpus AI</span>
                    <span class="ml-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-success-50 text-success-600 font-label-code text-label-code">
                        <?= $counts['active'] ?> Aktif
                    </span>
                </button>
            </form>
            <?php if ($canManage): ?>
                <button type="button" onclick="document.getElementById('upload-modal-preview').scrollIntoView({behavior:'smooth'})"
                        class="flex items-center gap-space-xs px-space-lg py-2.5 rounded-lg bg-primary-700 text-on-primary shadow-md hover:bg-primary-600 transition-all">
                    <span class="material-symbols-outlined text-[20px]">upload_file</span>
                    <span class="font-body-strong text-body-strong">+ Unggah Dokumen / SOP Baru</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4 Quick Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">menu_book</span></div>
                <span class="px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-micro text-micro font-semibold">100% Sahih</span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2"><span class="font-headline-lg text-headline-lg"><?= $counts['active'] ?></span><span class="font-caption text-caption text-text-muted">Dokumen Resmi</span></div>
                <div class="font-body-strong text-body-strong mt-1">Total Dokumen Aktif</div>
            </div>
        </div>
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-warning-50 text-warning-600 flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">pending_actions</span></div>
                <span class="px-2 py-0.5 rounded-full bg-warning-50 text-warning-600 font-label-code text-label-code">Antrean</span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2"><span class="font-headline-lg text-headline-lg text-warning-600"><?= $counts['pending'] ?></span><span class="font-caption text-caption text-text-muted">Draft SOP</span></div>
                <div class="font-body-strong text-body-strong mt-1">Menunggu Pengesahan Lurah</div>
            </div>
        </div>
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-surface-muted text-text-muted flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">archive</span></div>
                <span class="px-2 py-0.5 rounded-full bg-surface-muted text-text-muted font-label-code text-label-code">Terkunci</span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2"><span class="font-headline-lg text-headline-lg"><?= $counts['archived'] ?></span><span class="font-caption text-caption text-text-muted">Versi Lama</span></div>
                <div class="font-body-strong text-body-strong mt-1">Dokumen Diarsipkan</div>
            </div>
        </div>
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-lg bg-primary-100 text-primary-900 flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">balance</span></div>
                <span class="font-caption text-caption text-success-600 font-semibold">Grounded</span>
            </div>
            <div class="mt-space-md">
                <div class="flex items-baseline gap-2"><span class="font-headline-lg text-headline-lg text-primary-700">100%</span></div>
                <div class="font-body-strong text-body-strong mt-1">Kepatuhan Standar Amanah</div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="<?= url('/documents') ?>" class="rounded-xl bg-surface-pure p-space-md shadow-sm flex flex-col gap-space-md">
        <div class="flex flex-col md:flex-row items-center gap-space-sm">
            <div class="relative flex-1 w-full">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted text-[20px]">search</span>
                <input name="q" value="<?= e($search) ?>" type="text" placeholder="Cari judul dokumen, kode SOP, atau catatan perubahan..."
                       class="w-full pl-10 pr-space-md py-2.5 rounded-lg bg-surface-muted text-text-dominant focus:bg-surface-pure focus:outline-none"/>
            </div>
            <select name="status" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2.5 rounded-lg bg-surface-muted text-text-dominant">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif Terverifikasi</option>
                <option value="pending_approval" <?= $statusFilter === 'pending_approval' ? 'selected' : '' ?>>Dalam Pengesahan</option>
                <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Diarsipkan</option>
            </select>
            <select name="category" onchange="this.form.submit()" class="w-full md:w-56 px-3 py-2.5 rounded-lg bg-surface-muted text-text-dominant">
                <option value="all" <?= $categoryFilter === 'all' ? 'selected' : '' ?>>Semua Kategori</option>
                <?php foreach (['SOP & Tata Tertib', 'Kode Etik Santri', 'Jadwal & Agenda', 'Surat Keputusan Pengasuh'] as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary-700 text-on-primary font-caption text-caption font-semibold">Cari</button>
        </div>
    </form>

    <!-- Main Document Table -->
    <div class="rounded-xl bg-surface-pure shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-muted text-text-muted font-micro text-micro uppercase tracking-wider">
                        <th class="py-3.5 px-space-md font-semibold">Dokumen &amp; Versi</th>
                        <th class="py-3.5 px-space-md font-semibold">Kategori &amp; Lingkup</th>
                        <th class="py-3.5 px-space-md font-semibold">Tanggal Efektif</th>
                        <th class="py-3.5 px-space-md font-semibold">Pengunggah &amp; Verifikator</th>
                        <th class="py-3.5 px-space-md font-semibold">Status Korpus Chatbot</th>
                        <th class="py-3.5 px-space-md text-right font-semibold">Aksi Kelola</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-border text-body-default">
                    <?php if (empty($documents)): ?>
                        <tr><td colspan="6" class="py-8 text-center text-text-muted">Belum ada dokumen yang sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php $docSecs = $sectionsByDoc[(int) $doc['id']] ?? []; ?>
                            <tr class="transition-colors <?= $doc['status'] === 'pending_approval' ? 'bg-warning-50/30 hover:bg-warning-50/60' : ($doc['status'] === 'archived' ? 'opacity-75 bg-surface-muted/40' : 'hover:bg-primary-50/40') ?>">
                                <td class="py-4 px-space-md">
                                    <div class="flex items-start gap-space-sm">
                                        <div class="w-9 h-9 rounded flex items-center justify-center shrink-0 mt-0.5 <?= $doc['status'] === 'archived' ? 'bg-surface-border text-text-muted' : ($doc['status'] === 'pending_approval' ? 'bg-warning-50 text-warning-600' : 'bg-error-container/60 text-error') ?>">
                                            <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-body-strong text-body-strong <?= $doc['status'] === 'archived' ? 'line-through text-text-muted' : 'text-text-dominant' ?>"><?= e($doc['title']) ?></span>
                                                <span class="font-label-code text-label-code px-1.5 py-0.5 rounded bg-primary-100 text-primary-700 font-semibold">v<?= e($doc['version']) ?></span>
                                            </div>
                                            <span class="font-caption text-caption text-text-muted mt-0.5"><?= (int) $doc['page_count'] ?> Hal PDF • Ref: <?= e($doc['doc_code']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-space-md">
                                    <div class="flex flex-col">
                                        <span class="font-body-strong text-caption"><?= e($doc['category']) ?></span>
                                        <span class="font-caption text-micro text-text-muted"><?= e($doc['audience']) ?></span>
                                    </div>
                                </td>
                                <td class="py-4 px-space-md whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span class="font-label-code text-label-code font-medium"><?= e(tgl_indo($doc['effective_date'])) ?></span>
                                        <span class="font-caption text-micro <?= $doc['status'] === 'archived' ? 'text-text-muted' : 'text-success-600' ?>">
                                            <?= $doc['expiry_date'] ? 's.d. ' . e(tgl_indo($doc['expiry_date'])) : 'Berlaku Aktif' ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="py-4 px-space-md">
                                    <div class="flex flex-col">
                                        <span class="font-caption text-caption font-medium"><?= e($doc['uploader_name'] ?? 'Sekretariat') ?></span>
                                        <span class="font-caption text-micro text-text-muted flex items-center gap-1">
                                            <?php if ($doc['approver_name']): ?>
                                                <span class="material-symbols-outlined text-[13px] text-success-600">verified</span> Disahkan <?= e($doc['approver_name']) ?>
                                            <?php else: ?>
                                                <span class="material-symbols-outlined text-[13px] text-warning-600">hourglass_empty</span> Menunggu Lurah
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="py-4 px-space-md">
                                    <?php
                                    $statusLabel = match ($doc['status']) {
                                        'active' => 'Terindeks (' . (int) $doc['citation_count'] . ' Sitasi)',
                                        'pending_approval' => 'Belum Diindeks (Tinjauan)',
                                        default => 'Diarsipkan (Nonaktif)',
                                    };
                                    component('status_badge', ['status' => $doc['status'], 'label' => $statusLabel]);
                                    ?>
                                </td>
                                <td class="py-4 px-space-md text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" onclick='openDocCitationModal(<?= json_encode($doc) ?>, <?= json_encode($docSecs) ?>)' title="Lihat Kutipan Pasal"
                                                class="p-1.5 rounded-lg text-text-muted hover:text-primary-700 hover:bg-surface-muted transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">format_quote</span>
                                        </button>
                                        <a href="<?= url('/documents/download?id=' . (int) $doc['id']) ?>" target="_blank" title="Unduh / Buka PDF"
                                           class="p-1.5 rounded-lg text-text-muted hover:text-primary-700 hover:bg-surface-muted transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">download</span>
                                        </a>
                                        <?php if ($doc['status'] === 'pending_approval' && $isLurah): ?>
                                            <form method="POST" action="<?= url('/documents/approve') ?>">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                                                <button type="submit" class="px-2.5 py-1 rounded bg-primary-700 hover:bg-primary-600 text-on-primary font-caption text-caption font-semibold">
                                                    Sahkan &amp; Aktifkan
                                                </button>
                                            </form>
                                        <?php elseif ($doc['status'] === 'active' && $canManage): ?>
                                            <form method="POST" action="<?= url('/documents/archive') ?>" onsubmit="return confirm('Arsipkan dokumen ini dari indeks chatbot?')">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                                                <button type="submit" title="Arsipkan Versi Ini" class="p-1.5 rounded-lg text-text-muted hover:text-critical-600 hover:bg-critical-50 transition-colors">
                                                    <span class="material-symbols-outlined text-[18px]">archive</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Split Section: SOP Lifecycle & Live Audit Log -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
        <div class="lg:col-span-7 rounded-xl bg-surface-pure p-space-lg shadow-sm">
            <h2 class="font-headline-sm text-headline-sm text-text-dominant mb-space-sm">Alur Manajemen Siklus Versi Dokumen (SOP Lifecycle)</h2>
            <div class="rounded-lg bg-primary-50/70 p-space-md mb-space-md font-caption text-caption text-text-dominant">
                <strong>Prinsip Zero-Hallucination:</strong> Saat versi baru disahkan oleh Lurah Pondok, versi lama dengan kode dokumen yang sama otomatis dialihkan ke status <em>Arsip Terkunci</em>.
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-space-sm">
                <div class="rounded-lg bg-surface-muted p-space-sm"><div class="font-label-code text-primary-700 font-bold">TAHAP 01</div><div class="font-body-strong text-caption mt-1">Unggah Draf PDF</div><p class="font-caption text-micro text-text-muted mt-1">Sekretaris mengunggah PDF, versi &amp; pasal kunci.</p></div>
                <div class="rounded-lg bg-surface-muted p-space-sm"><div class="font-label-code text-primary-700 font-bold">TAHAP 02</div><div class="font-body-strong text-caption mt-1">Hash SHA-256</div><p class="font-caption text-micro text-text-muted mt-1">Sistem menghitung integritas berkas resmi.</p></div>
                <div class="rounded-lg bg-surface-muted p-space-sm"><div class="font-label-code text-warning-600 font-bold">TAHAP 03</div><div class="font-body-strong text-caption mt-1">Disposisi Lurah</div><p class="font-caption text-micro text-text-muted mt-1">Lurah memverifikasi keabsahan aturan.</p></div>
                <div class="rounded-lg bg-primary-100 p-space-sm"><div class="font-label-code text-primary-900 font-bold">TAHAP 04</div><div class="font-body-strong text-caption mt-1">Live di AIKA</div><p class="font-caption text-micro text-primary-700 mt-1">Aktif instan, versi lama diarsipkan.</p></div>
            </div>
        </div>

        <div class="lg:col-span-5 rounded-xl bg-surface-pure p-space-lg shadow-sm">
            <div class="flex items-center justify-between mb-space-md">
                <h2 class="font-headline-sm text-headline-sm text-text-dominant">Audit Log Dokumen</h2>
                <span class="px-2 py-0.5 rounded-full bg-success-50 text-success-600 font-micro text-micro font-semibold">Live</span>
            </div>
            <div class="space-y-space-sm">
                <?php foreach ($auditLogs as $log): ?>
                    <div class="p-2.5 rounded-lg bg-surface-muted flex flex-col gap-0.5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-code text-micro font-bold text-primary-700"><?= e($log['action']) ?></span>
                            <span class="font-label-code text-micro text-text-muted"><?= e(waktu_wib($log['created_at'])) ?></span>
                        </div>
                        <p class="font-caption text-caption text-text-dominant"><?= e($log['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Upload New Document Form Panel -->
    <?php if ($canManage): ?>
    <div id="upload-modal-preview" class="rounded-xl bg-surface-pure shadow-md overflow-hidden">
        <div class="bg-primary-900 text-surface-pure p-space-md flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <div class="w-8 h-8 rounded bg-primary-700 flex items-center justify-center text-primary-fixed">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span>
                </div>
                <div>
                    <div class="font-body-strong text-body-strong text-surface-pure">Unggah / Pembaruan Dokumen Rujukan Resmi</div>
                    <div class="font-caption text-caption text-primary-100/75">Otomatis terindeks ke mesin tanya-jawab santri setelah disahkan</div>
                </div>
            </div>
        </div>
        <form method="POST" action="<?= url('/documents/store') ?>" enctype="multipart/form-data" class="p-space-lg grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            <?= Auth::csrfField() ?>
            <div class="lg:col-span-4 flex flex-col">
                <label class="font-body-strong text-body-strong text-text-dominant mb-2">Berkas PDF Resmi (Opsional untuk Simulasi)</label>
                <label class="flex-1 rounded-xl border-2 border-dashed border-surface-border bg-surface-muted hover:bg-primary-50/50 transition-colors p-space-lg flex flex-col items-center justify-center text-center cursor-pointer min-h-[200px]">
                    <span class="material-symbols-outlined text-primary-700 text-[34px] mb-2">cloud_upload</span>
                    <span class="font-body-strong text-caption text-text-dominant">Klik untuk Pilih Berkas .PDF</span>
                    <span class="font-caption text-micro text-text-muted mt-1">Maks. 10 MB • Jika kosong, sistem membuat PDF otomatis</span>
                    <input type="file" name="pdf_file" accept=".pdf,application/pdf" class="mt-3 text-xs text-text-muted max-w-full"/>
                </label>
            </div>
            <div class="lg:col-span-8 space-y-space-md">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-space-sm">
                    <div class="sm:col-span-2">
                        <label class="block font-body-strong text-caption mb-1">Judul Dokumen / Aturan *</label>
                        <input name="title" type="text" required placeholder="Misal: SOP Ketertiban Masjid 2026" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                    </div>
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Kode Dokumen</label>
                        <input name="doc_code" type="text" placeholder="SOP-ALB-2026-01" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border font-label-code text-caption"/>
                    </div>
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Versi *</label>
                        <input name="version" type="text" required value="1.0" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border font-label-code text-caption"/>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-sm">
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Kategori</label>
                        <select name="category" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default">
                            <option>SOP &amp; Tata Tertib</option>
                            <option>Kode Etik Santri</option>
                            <option>Jadwal &amp; Agenda</option>
                            <option>Surat Keputusan Pengasuh</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Lingkup Santri</label>
                        <input name="audience" type="text" value="Santri Putra & Putri" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                    </div>
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Tanggal Berlaku</label>
                        <input name="effective_date" type="date" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Pasal / Bab Rujukan Utama</label>
                        <input name="chapter_ref" type="text" placeholder="Contoh: Bab II Pasal 3 Ayat 1" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                    </div>
                    <div>
                        <label class="block font-body-strong text-caption mb-1">Kata Kunci Pencarian Chatbot</label>
                        <input name="keywords" type="text" placeholder="Contoh: masjid sholat jamaah terlambat" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                    </div>
                </div>
                <div>
                    <label class="block font-body-strong text-caption mb-1">Kutipan Ringkas Aturan (Untuk Jawaban AIKA)</label>
                    <textarea name="content_excerpt" rows="2" placeholder="Ringkasan aturan sahih yang akan dikutip chatbot saat ditanya santri..." class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"></textarea>
                </div>
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-sm pt-2">
                    <label class="inline-flex items-center gap-2 font-caption text-caption cursor-pointer">
                        <input type="checkbox" name="auto_archive" value="1" checked class="rounded text-primary-700"/>
                        <span>Arsipkan versi lama otomatis saat disahkan</span>
                    </label>
                    <button type="submit" class="px-space-lg py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">send_and_archive</span>
                        <span><?= $isLurah ? 'Simpan & Aktifkan Langsung' : 'Ajukan ke Lurah Pondok' ?></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Preview Kutipan Pasal -->
<div id="modal-doc-citations" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-xl overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <div>
                <h3 id="modal-doc-title" class="font-body-strong text-subheading font-semibold">Rujukan Dokumen</h3>
                <p id="modal-doc-meta" class="font-caption text-caption text-primary-fixed-dim"></p>
            </div>
            <button type="button" onclick="AIKA.closeModal('modal-doc-citations')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <div id="modal-doc-sections" class="p-space-lg space-y-3 max-h-[65vh] overflow-y-auto"></div>
    </div>
</div>

<script>
function openDocCitationModal(doc, sections) {
    document.getElementById('modal-doc-title').textContent = doc.title + ' (v' + doc.version + ')';
    document.getElementById('modal-doc-meta').textContent = doc.doc_code + ' • ' + doc.category;
    const container = document.getElementById('modal-doc-sections');
    container.innerHTML = '';
    if (!sections || sections.length === 0) {
        container.innerHTML = '<p class="font-caption text-caption text-text-muted">Belum ada simpul kutipan pasal yang diekstraksi untuk dokumen ini. Catatan perubahan: ' + AIKA.escapeHtml(doc.changelog || '-') + '</p>';
    } else {
        sections.forEach(s => {
            const box = document.createElement('div');
            box.className = 'p-3 rounded-xl bg-primary-50 border border-primary-100 space-y-1';
            box.innerHTML = `
                <div class="font-label-code text-micro font-bold text-primary-700">${AIKA.escapeHtml(s.chapter_ref)} — ${AIKA.escapeHtml(s.section_title)}</div>
                <p class="font-caption text-caption text-text-dominant">${AIKA.escapeHtml(s.full_text)}</p>
            `;
            container.appendChild(box);
        });
    }
    AIKA.openModal('modal-doc-citations');
}
</script>
