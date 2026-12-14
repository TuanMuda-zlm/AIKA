<?php
$user = $currentUser;
$canManage = in_array($user['role'], ['lurah', 'sekretaris'], true);
?>
<div class="flex flex-col w-full space-y-space-lg">
    <?php component('simulation_banner', [
        'badge' => '[MODE SIMULASI PROTOTIPE]',
        'title' => 'Modul Pengelolaan Jadwal & Piket Rujukan AIKA Al Barokah',
        'desc' => 'Chatbot santri merujuk 100% pada jadwal berstatus <strong>Aktif &amp; Tersinkron</strong>. Versi lampau diarsipkan untuk mencegah bentrok penugasan.',
        'rightText' => 'Sync Hash: #JK-9942',
    ]); ?>

    <!-- Page Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md">
        <div>
            <div class="flex items-center gap-space-xs">
                <span class="font-micro text-micro uppercase tracking-wider font-bold text-primary-600">Sekretariat &amp; Administrasi Santri</span>
            </div>
            <h1 class="font-headline-md text-headline-md text-text-dominant tracking-tight mt-0.5">Manajemen Jadwal Kegiatan &amp; Piket Santri</h1>
            <p class="font-body-default text-body-default text-text-muted mt-1">
                Kelola agenda taklim, piket kebersihan &amp; dapur asrama, serta keamanan pesantren terverifikasi AIKA.
            </p>
        </div>
        <div class="flex items-center gap-space-sm flex-wrap shrink-0">
            <form method="POST" action="<?= url('/schedules/sync') ?>">
                <?= Auth::csrfField() ?>
                <button type="submit" class="flex items-center gap-2 px-space-md py-2.5 rounded-lg bg-surface-pure text-text-dominant hover:bg-primary-50 shadow-sm font-body-strong text-body-strong">
                    <span class="material-symbols-outlined text-primary-600 text-[20px]">sync</span>
                    <span>Sinkronisasi ke Chatbot (<?= $counts['indexed'] ?> Slot)</span>
                </button>
            </form>
            <?php if ($canManage): ?>
                <button type="button" onclick="openScheduleModal(false)" class="flex items-center gap-2 px-space-md py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-surface-pure font-body-strong text-body-strong shadow-md">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span>
                    <span>+ Tambah / Parse Jadwal Baru</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3 Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex items-center justify-between">
            <div>
                <div class="font-caption text-caption text-text-muted">Total Jadwal Rujukan</div>
                <div class="font-headline-lg text-headline-lg font-bold mt-1"><?= $counts['indexed'] ?> <span class="text-body-strong text-primary-700 font-semibold">Slot Aktif</span></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-success-50 text-success-600 flex items-center justify-center"><span class="material-symbols-outlined text-[24px]">event_available</span></div>
        </div>
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex items-center justify-between">
            <div>
                <div class="font-caption text-caption text-text-muted">Cakupan Divisi Asrama</div>
                <div class="font-headline-lg text-headline-lg font-bold mt-1"><?= $counts['divisions'] ?> <span class="text-body-strong text-primary-700 font-semibold">Divisi Inti</span></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-primary-50 text-primary-700 flex items-center justify-center"><span class="material-symbols-outlined text-[24px]">diversity_3</span></div>
        </div>
        <div class="rounded-xl bg-surface-pure p-space-md shadow-sm flex items-center justify-between">
            <div>
                <div class="font-caption text-caption text-text-muted">Menunggu Validasi</div>
                <div class="font-headline-lg text-headline-lg text-warning-600 font-bold mt-1"><?= $counts['review'] ?> <span class="text-body-strong font-semibold">Revisi</span></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-warning-50 text-warning-600 flex items-center justify-center"><span class="material-symbols-outlined text-[24px]">pending_actions</span></div>
        </div>
    </div>

    <!-- Filter Bar & View Switcher -->
    <form method="GET" action="<?= url('/schedules') ?>" class="bg-surface-pure p-space-md rounded-xl shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-space-md">
        <input type="hidden" name="view" value="<?= e($viewMode) ?>"/>
        <div class="relative w-full xl:w-80">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
            <input name="q" value="<?= e($search) ?>" type="text" placeholder="Cari jadwal, ustadz, kamar..." class="w-full pl-10 pr-4 py-2 bg-surface-muted rounded-lg text-body-default focus:bg-surface-pure focus:outline-none"/>
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <?php
            $divs = [
                'all' => 'Semua Divisi',
                'taklim' => 'Taklim & Kitab',
                'kebersihan' => 'Piket Kebersihan',
                'dapur' => 'Piket Dapur',
                'keamanan' => 'Keamanan',
            ];
            ?>
            <?php foreach ($divs as $dKey => $dLabel): ?>
                <a href="<?= url('/schedules?division=' . $dKey . '&view=' . $viewMode) ?>"
                   class="px-3 py-1.5 rounded-lg font-caption text-caption whitespace-nowrap transition-colors <?= $divisionFilter === $dKey ? 'bg-primary-700 text-surface-pure font-semibold' : 'bg-surface-muted text-text-muted hover:bg-primary-50 hover:text-primary-700' ?>">
                    <?= e($dLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="flex items-center gap-1 bg-surface-muted p-1 rounded-lg self-start xl:self-auto">
            <a href="<?= url('/schedules?division=' . $divisionFilter . '&view=table') ?>" class="px-3 py-1.5 rounded font-caption text-caption font-semibold <?= $viewMode === 'table' ? 'bg-surface-pure shadow-sm text-primary-700' : 'text-text-muted' ?>">Tabel Rujukan</a>
            <a href="<?= url('/schedules?division=' . $divisionFilter . '&view=calendar') ?>" class="px-3 py-1.5 rounded font-caption text-caption font-semibold <?= $viewMode === 'calendar' ? 'bg-surface-pure shadow-sm text-primary-700' : 'text-text-muted' ?>">Kalender Grid</a>
        </div>
    </form>

    <!-- Data View: Table or Weekly Calendar Grid -->
    <?php if ($viewMode === 'calendar'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-md">
            <?php foreach ($schedules as $s): ?>
                <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border flex flex-col justify-between gap-2">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-label-code text-micro px-2 py-0.5 rounded bg-primary-50 text-primary-700 font-semibold uppercase"><?= e($s['division']) ?></span>
                            <?php component('status_badge', ['status' => $s['sync_status'], 'label' => $s['sync_status'] === 'indexed' ? 'Terindeks' : ($s['sync_status'] === 'review' ? 'Menunggu Validasi' : 'Arsip')]); ?>
                        </div>
                        <h3 class="font-body-strong text-body-strong text-primary-900 mt-2"><?= e($s['title']) ?></h3>
                        <p class="font-caption text-caption text-text-muted mt-0.5"><?= e($s['location']) ?> • <?= e($s['target_audience']) ?></p>
                    </div>
                    <div class="pt-2 border-t border-surface-border flex items-center justify-between">
                        <div>
                            <div class="font-body-strong text-caption text-primary-700"><?= e($s['frequency']) ?></div>
                            <div class="font-label-code text-micro text-text-muted"><?= e($s['time_range']) ?></div>
                        </div>
                        <span class="font-caption text-micro text-text-muted"><?= e($s['kamar_assigned'] ?: $s['pic_name']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="w-full bg-surface-pure rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-muted text-text-muted font-caption text-caption uppercase tracking-wider">
                            <th class="py-3 px-space-md font-semibold">Nama Kegiatan / Agenda Piket</th>
                            <th class="py-3 px-space-md font-semibold">Pengampu / Kamar</th>
                            <th class="py-3 px-space-md font-semibold">Kelompok &amp; Lokasi</th>
                            <th class="py-3 px-space-md font-semibold">Jadwal &amp; Jam</th>
                            <th class="py-3 px-space-md font-semibold">Status Chatbot AIKA</th>
                            <th class="py-3 px-space-md text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-muted font-body-default text-body-default">
                        <?php foreach ($schedules as $s): ?>
                            <tr class="<?= $s['sync_status'] === 'review' ? 'bg-warning-50/40' : 'hover:bg-primary-50/40' ?> transition-colors">
                                <td class="py-3.5 px-space-md">
                                    <div class="font-body-strong text-body-strong text-text-dominant"><?= e($s['title']) ?></div>
                                    <div class="font-caption text-caption text-text-muted"><?= e($s['subtitle'] ?? $s['schedule_code']) ?></div>
                                </td>
                                <td class="py-3.5 px-space-md">
                                    <div class="font-body-strong text-caption"><?= e($s['kamar_assigned'] ?: $s['pic_name']) ?></div>
                                    <div class="font-caption text-micro text-text-muted"><?= e($s['pic_name']) ?></div>
                                </td>
                                <td class="py-3.5 px-space-md">
                                    <div class="font-body-strong text-caption"><?= e($s['target_audience']) ?></div>
                                    <div class="font-caption text-micro text-text-muted"><?= e($s['location']) ?></div>
                                </td>
                                <td class="py-3.5 px-space-md">
                                    <div class="font-body-strong text-caption text-primary-700"><?= e($s['frequency']) ?></div>
                                    <div class="font-label-code text-label-code text-text-muted"><?= e($s['time_range']) ?></div>
                                </td>
                                <td class="py-3.5 px-space-md">
                                    <?php
                                    $lbl = match ($s['sync_status']) {
                                        'indexed' => 'Terindeks (' . (int) $s['citation_count'] . ' Sitasi)',
                                        'review' => 'Menunggu Verifikasi',
                                        default => 'Diarsipkan',
                                    };
                                    component('status_badge', ['status' => $s['sync_status'], 'label' => $lbl]);
                                    ?>
                                </td>
                                <td class="py-3.5 px-space-md text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <?php if ($s['sync_status'] === 'review' && $canManage): ?>
                                            <form method="POST" action="<?= url('/schedules/approve') ?>">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="schedule_id" value="<?= (int) $s['id'] ?>"/>
                                                <input type="hidden" name="decision" value="approve"/>
                                                <button type="submit" class="px-2.5 py-1 rounded bg-primary-700 hover:bg-primary-600 text-surface-pure font-caption text-caption font-semibold">Setujui &amp; Sync</button>
                                            </form>
                                        <?php elseif ($s['sync_status'] === 'indexed' && $canManage): ?>
                                            <form method="POST" action="<?= url('/schedules/approve') ?>">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="schedule_id" value="<?= (int) $s['id'] ?>"/>
                                                <input type="hidden" name="decision" value="archive"/>
                                                <button type="submit" title="Arsipkan Jadwal" class="p-1.5 rounded-lg text-text-muted hover:text-critical-600 hover:bg-critical-50">
                                                    <span class="material-symbols-outlined text-[18px]">archive</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bottom Split: WhatsApp Extraction Pipeline & Live RAG Query Tester -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
        <div class="lg:col-span-7 bg-surface-pure rounded-xl p-space-lg shadow-sm flex flex-col justify-between gap-space-md">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-subheading text-subheading font-bold text-text-dominant">Alur Ekstraksi Jadwal dari WhatsApp Pengurus (FR-04)</h2>
                    <span class="font-label-code text-micro px-2 py-0.5 bg-primary-100 text-primary-700 rounded-full font-semibold">Parser Aktif</span>
                </div>
                <p class="font-caption text-caption text-text-muted mb-space-md">
                    Salin teks pengumuman WA divisi pondok, sistem otomatis mengekstrak divisi, kamar, jam pelaksanaan, dan lokasi tanpa mengetik ulang dari nol.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
                    <div class="rounded-xl bg-surface-muted p-space-sm"><div class="font-label-code text-primary-700 font-bold">01. SALIN WA</div><p class="font-caption text-micro text-text-muted mt-1">Tempel teks pengumuman grup pengurus.</p></div>
                    <div class="rounded-xl bg-surface-muted p-space-sm"><div class="font-label-code text-primary-700 font-bold">02. PARSE OTOMATIS</div><p class="font-caption text-micro text-text-muted mt-1">Sistem memetakan kamar, hari &amp; jam WIB.</p></div>
                    <div class="rounded-xl bg-surface-muted p-space-sm"><div class="font-label-code text-success-600 font-bold">03. TERINDEKS AIKA</div><p class="font-caption text-micro text-text-muted mt-1">Langsung dijawab sahih di chatbot santri.</p></div>
                </div>
            </div>
            <?php if ($canManage): ?>
                <div class="bg-primary-50 p-space-md rounded-xl flex items-center justify-between gap-3">
                    <div>
                        <div class="font-body-strong text-caption text-primary-900">Uji Ekstraksi Pesan Pengurus WhatsApp</div>
                        <div class="font-caption text-micro text-text-muted">Tempel teks edaran piket atau taklim untuk langsung ditambahkan ke database.</div>
                    </div>
                    <button type="button" onclick="openScheduleModal(true)" class="px-space-md py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-surface-pure font-caption text-caption font-semibold shrink-0">
                        Buka Parser Teks
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-5 bg-surface-pure rounded-xl p-space-lg shadow-sm flex flex-col justify-between gap-space-md">
            <div>
                <h2 class="font-subheading text-subheading font-bold text-text-dominant">Simulasi Query Chatbot Jadwal</h2>
                <p class="font-caption text-caption text-text-muted mt-0.5 mb-space-md">Uji langsung jawaban santri berdasarkan jadwal terindeks saat ini.</p>
                <form method="GET" action="<?= url('/schedules') ?>" class="flex gap-2 mb-space-md">
                    <input name="rag_q" type="text" value="<?= e($ragQuery) ?>" placeholder="Contoh: Kapan pengajian Madrasah Diniyah?" class="flex-1 px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-caption"/>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-primary-700 text-on-primary font-caption text-caption font-semibold">Uji</button>
                </form>
                <?php if ($ragResult): ?>
                    <div class="p-space-md rounded-xl bg-surface-muted space-y-2">
                        <div class="font-label-code text-micro font-bold <?= $ragResult['answer_status'] === 'verified' ? 'text-success-600' : 'text-warning-600' ?>">
                            AIKA ASSISTANT • <?= $ragResult['answer_status'] === 'verified' ? 'RUJUKAN SAHIH' : 'BELUM TERSEDIA' ?>
                        </div>
                        <p class="font-caption text-caption text-text-dominant"><?= e($ragResult['message']) ?></p>
                    </div>
                <?php else: ?>
                    <div class="p-space-md rounded-xl bg-surface-muted font-caption text-caption text-text-muted">
                        Coba ketik pertanyaan jadwal di atas untuk menguji sinkronisasi korpus jadwal.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Parse Jadwal -->
<?php if ($canManage): ?>
<div id="modal-new-schedule" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <div>
                <h3 class="font-headline-sm text-headline-sm font-semibold">Formulir Kompilasi Jadwal &amp; Piket Baru</h3>
                <p class="font-caption text-caption text-primary-fixed-dim">Input manual atau tempel pengumuman WhatsApp pengurus</p>
            </div>
            <button type="button" onclick="AIKA.closeModal('modal-new-schedule')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <form method="POST" action="<?= url('/schedules/store') ?>" class="p-space-lg space-y-space-md max-h-[78vh] overflow-y-auto">
            <?= Auth::csrfField() ?>
            <div class="p-space-sm rounded-xl bg-primary-50 border border-primary-100">
                <label class="block font-body-strong text-caption text-primary-900 mb-1">Tempel Pengumuman WA Asrama (Opsional - Auto Parse)</label>
                <textarea name="raw_wa_text" rows="2" placeholder="Contoh: Assalamu'alaikum, jadwal piket kebersihan kamar Umar 04 hari Sabtu pukul 06:00 - 07:30 WIB membersihkan halaman masjid."
                          class="w-full px-3 py-2 rounded-lg bg-surface-pure border border-surface-border text-caption"></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Nama Agenda / Piket</label>
                    <input name="title" type="text" placeholder="Kosongkan jika menggunakan Auto-Parse WA" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Divisi Kepengurusan</label>
                    <select name="division" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default">
                        <option value="taklim">Taklim &amp; Pengajian Kitab</option>
                        <option value="kebersihan">Piket Kebersihan Asrama</option>
                        <option value="dapur">Piket Dapur &amp; Konsumsi</option>
                        <option value="keamanan">Keamanan &amp; Ketertiban</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Target Santri</label>
                    <select name="target_audience" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default">
                        <option>Santri Putra &amp; Putri</option>
                        <option>Santri Putra</option>
                        <option>Santri Putri</option>
                    </select>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Frekuensi / Hari</label>
                    <input name="frequency" type="text" placeholder="Misal: Tiap Jumat Pagi" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Rentang Jam (WIB)</label>
                    <input name="time_range" type="text" placeholder="Misal: 06:00 - 07:30 WIB" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Lokasi</label>
                    <input name="location" type="text" value="Komplek Asrama Pondok" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Penanggung Jawab</label>
                    <input name="pic_name" type="text" value="<?= e($user['name']) ?>" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
                <div>
                    <label class="block font-caption text-caption font-semibold mb-1">Kamar Bertugas</label>
                    <input name="kamar_assigned" type="text" placeholder="Misal: Kamar Umar 04" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"/>
                </div>
            </div>
            <div class="flex items-center justify-end gap-space-sm pt-2">
                <button type="button" onclick="AIKA.closeModal('modal-new-schedule')" class="px-4 py-2 rounded-lg text-text-muted font-body-strong text-caption">Batal</button>
                <button type="submit" name="action_mode" value="draft" class="px-4 py-2 rounded-lg bg-surface-muted hover:bg-surface-border text-text-dominant font-body-strong text-caption">Simpan Draft</button>
                <button type="submit" name="action_mode" value="publish" class="px-4 py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-caption shadow-sm">Ekstraksi &amp; Publikasikan</button>
            </div>
        </form>
    </div>
</div>
<script>
function openScheduleModal(focusWa) {
    AIKA.openModal('modal-new-schedule');
    if (focusWa) {
        document.querySelector('#modal-new-schedule textarea[name="raw_wa_text"]')?.focus();
    }
}
</script>
<?php endif; ?>
