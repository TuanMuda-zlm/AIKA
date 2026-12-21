<?php
$user = $currentUser;
$tab = $activeTab ?? 'chat';
?>

<?php if ($tab === 'chat'): ?>
<div class="flex flex-col w-full pb-28">
    <!-- 1. Compact Session Info Bar -->
    <aside aria-label="Informasi Sesi Santri" class="mx-space-md mb-space-md mt-space-sm px-space-md py-space-sm rounded-xl bg-surface-pure border border-surface-border shadow-sm">
        <div class="flex items-center justify-between gap-space-xs">
            <div class="flex items-center gap-space-xs min-w-0">
                <div class="w-6 h-6 rounded-full bg-primary-50 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-primary-700 text-[15px]">person</span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-body-strong text-caption text-text-dominant"><?= e($user['name']) ?></span>
                        <span class="font-label-code text-caption text-text-muted">• NIS <?= e($user['code_id']) ?></span>
                    </div>
                    <p class="font-caption text-micro text-text-muted leading-snug truncate">
                        Kamar <?= e($user['kamar'] ?? '-') ?> • <?= count($activeDocs) ?> Dokumen Resmi Aktif
                    </p>
                </div>
            </div>
            <form method="POST" action="<?= url('/santri/reset-chat') ?>" class="shrink-0">
                <?= Auth::csrfField() ?>
                <button type="submit" title="Bersihkan Riwayat Obrolan" class="px-2.5 py-1 rounded-lg bg-surface-muted hover:bg-surface-border text-text-dominant font-micro text-micro font-semibold flex items-center gap-1 transition-colors">
                    <span class="material-symbols-outlined text-[13px]">refresh</span>
                    <span>Reset</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- 2. Conversation Thread -->
    <section id="chat-thread" aria-label="Alur Percakapan AIKA" class="flex flex-col gap-space-lg px-space-md pb-44" role="log" aria-live="polite">
        <!-- Welcome Greeting Card -->
        <article class="flex flex-col gap-space-sm">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-full bg-primary flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-on-primary text-[16px]">auto_awesome</span>
                </div>
                <span class="font-body-strong text-caption text-primary-900">AIKA Santri Assistant</span>
                <span class="font-label-code text-micro text-text-muted">Online</span>
            </div>
            <div class="bg-surface-pure rounded-2xl rounded-tl-sm p-space-md shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center gap-2 text-primary-700">
                    <span class="material-symbols-outlined text-[18px]">verified_user</span>
                    <h2 class="font-body-strong text-body-strong text-primary-900">Assalamu'alaikum warahmatullahi wabarakatuh</h2>
                </div>
                <p class="font-body-default text-body-default text-text-dominant">
                    Akhi/Ukhti <span class="font-body-strong text-primary-900"><?= e($user['name']) ?></span>, saya siap mendampingi Anda memeriksa ketentuan kode etik, SOP keamanan &amp; perizinan, jadwal kegiatan harian, serta informasi syahriah berdasarkan dokumen resmi Pondok Pesantren Al Barokah.
                </p>
                <!-- Quick Prompt Chips -->
                <div class="pt-space-xs">
                    <p class="font-caption text-micro text-text-muted uppercase tracking-wider mb-2 font-semibold">Aksi Cepat Disarankan</p>
                    <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
                        <?php
                        $quickPrompts = [
                            ['icon' => 'event_note', 'text' => 'Jadwal kegiatan harian & pengajian santri'],
                            ['icon' => 'payments', 'text' => 'Berapa biaya syahriah bulanan santri mukim?'],
                            ['icon' => 'account_balance_wallet', 'text' => 'Cek tagihan syahriah pribadi saya'],
                            ['icon' => 'door_front', 'text' => 'Ketentuan perizinan pulang & santri baru'],
                        ];
                        ?>
                        <?php foreach ($quickPrompts as $qp): ?>
                            <button type="button" onclick="fillAndAsk(<?= e(json_encode($qp['text'])) ?>)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-50 hover:bg-primary-100 text-primary-700 font-caption text-caption whitespace-nowrap transition-colors flex-shrink-0">
                                <span class="material-symbols-outlined text-[15px]"><?= e($qp['icon']) ?></span>
                                <span><?= e($qp['text']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </article>

        <!-- Personal Billing Alert Card (Only shown for this Santri's own billing record!) -->
        <?php if ($personalBilling && $personalBilling['payment_status'] !== 'Lunas'): ?>
        <article class="bg-surface-pure rounded-2xl p-space-md shadow-md flex flex-col gap-space-sm relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-accent-gold-500"></div>
            <div class="flex items-center justify-between gap-2 pt-1">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-warning-50 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-warning-600 text-[18px]">receipt_long</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 class="font-body-strong text-body-strong text-text-dominant truncate">Pemberitahuan Syahriah</h3>
                        <span class="font-caption text-micro text-text-muted">Simulasi Akun Pribadi Santri</span>
                    </div>
                </div>
                <?php component('status_badge', ['status' => $personalBilling['payment_status'], 'label' => $personalBilling['payment_status']]); ?>
            </div>
            <div class="grid grid-cols-2 gap-2 p-space-sm rounded-xl bg-surface-muted">
                <div class="flex flex-col">
                    <span class="font-caption text-micro text-text-muted">Periode Kewajiban</span>
                    <span class="font-body-strong text-caption text-text-dominant"><?= e($personalBilling['period']) ?></span>
                </div>
                <div class="flex flex-col">
                    <span class="font-caption text-micro text-text-muted">Jatuh Tempo</span>
                    <span class="font-label-code text-caption text-text-dominant"><?= e(tgl_indo($personalBilling['due_date'])) ?></span>
                </div>
                <div class="col-span-2 pt-1 border-t border-surface-border">
                    <span class="font-caption text-micro text-text-muted">Nominal Tertagih</span>
                    <div class="flex items-baseline gap-1">
                        <span class="font-headline-sm text-headline-sm text-primary-900 font-label-code"><?= e(rupiah($personalBilling['amount'])) ?></span>
                        <span class="font-caption text-micro text-text-muted">/ bulan</span>
                    </div>
                </div>
            </div>
            <p class="font-body-default text-caption text-text-muted leading-relaxed">
                <?php if ($personalReminder): ?>
                    <?= e($personalReminder['message_content']) ?>
                <?php else: ?>
                    Afwan, tagihan syahriah tercatat belum terkonfirmasi lunas di pembukuan. Pembayaran dapat diserahkan langsung ke Kantor Bendahara (<span class="font-body-strong text-text-dominant">Ust. Hanif</span>) atau melalui rekening resmi BSI Pesantren Al Barokah.
                <?php endif; ?>
            </p>
            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="AIKA.openModal('modal-confirm-billing')" class="flex-1 min-h-[44px] px-3 py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-caption flex items-center justify-center gap-1.5 transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                    <span>Konfirmasi Bendahara</span>
                </button>
                <a href="<?= url('/santri?tab=profil') ?>" class="min-h-[44px] px-3 py-2 rounded-lg bg-surface-muted hover:bg-surface-border text-text-dominant font-body-strong text-caption flex items-center justify-center gap-1 transition-colors">
                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                    <span>Rincian</span>
                </a>
            </div>
            <div class="flex items-center justify-center gap-1.5 pt-1 text-text-muted">
                <span class="material-symbols-outlined text-[13px]">lock</span>
                <span class="font-caption text-micro">Bukan WhatsApp nyata • Khusus akun pribadi santri NIS <?= e($user['code_id']) ?></span>
            </div>
        </article>
        <?php endif; ?>

        <!-- Dynamic Chat Thread Messages -->
        <?php foreach ($messages as $msg): ?>
            <?php if ($msg['sender_type'] === 'santri'): ?>
                <div class="flex flex-col items-end">
                    <div class="max-w-[85%] bg-primary-50 rounded-2xl rounded-tr-sm p-space-md shadow-sm border border-primary-100">
                        <p class="font-body-default text-body-default text-primary-900"><?= e($msg['message']) ?></p>
                    </div>
                    <div class="flex items-center gap-1 mt-1 pr-1">
                        <span class="font-label-code text-micro text-text-muted"><?= e(waktu_wib($msg['created_at'])) ?></span>
                        <span class="material-symbols-outlined text-success-600 text-[13px]">done_all</span>
                    </div>
                </div>
            <?php elseif ($msg['sender_type'] === 'pengurus'): ?>
                <div class="flex flex-col items-start gap-space-xs">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-accent-gold-500 text-on-secondary flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-[14px]">verified</span>
                        </div>
                        <span class="font-body-strong text-caption text-accent-gold-700">Balasan Resmi Pengurus</span>
                        <span class="font-label-code text-micro text-text-muted"><?= e(waktu_wib($msg['created_at'])) ?></span>
                    </div>
                    <div class="w-full bg-accent-gold-100/70 border border-accent-gold-500/30 rounded-2xl rounded-tl-sm p-space-md shadow-sm">
                        <p class="font-body-default text-body-default text-text-dominant leading-relaxed"><?= nl2br(e($msg['message'])) ?></p>
                    </div>
                </div>
            <?php else: ?>
                <div class="flex flex-col items-start gap-space-xs">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-primary flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-on-primary text-[14px]">auto_awesome</span>
                        </div>
                        <span class="font-body-strong text-caption text-primary-900">AIKA Al Barokah</span>
                        <span class="font-label-code text-micro text-text-muted"><?= e(waktu_wib($msg['created_at'])) ?></span>
                    </div>
                    <div class="w-full bg-surface-pure rounded-2xl rounded-tl-sm p-space-md shadow-sm flex flex-col gap-space-sm">
                        <?php if ($msg['answer_status'] === 'not_found' || $msg['answer_status'] === 'escalated'): ?>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-info-50 text-info-600 font-micro text-micro w-fit font-semibold">
                                <span class="material-symbols-outlined text-[14px]">help</span>
                                <span><?= $msg['answer_status'] === 'escalated' ? 'Tiket Eskalasi Terkirim' : 'Belum Tersedia di Sumber Resmi' ?></span>
                            </div>
                        <?php elseif ($msg['answer_status'] === 'financial_private'): ?>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-critical-50 text-critical-600 font-micro text-micro w-fit font-semibold">
                                <span class="material-symbols-outlined text-[14px]">lock</span>
                                <span>Privasi Finansial Terproteksi</span>
                            </div>
                        <?php endif; ?>

                        <div class="font-body-default text-body-default text-text-dominant leading-relaxed space-y-1.5"><?= preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', nl2br(e($msg['message']))) ?></div>

                        <?php if ($msg['answer_status'] === 'not_found'): ?>
                            <div class="rounded-xl bg-surface-muted p-space-sm flex flex-col gap-2">
                                <div class="flex items-start gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-info-50 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <span class="material-symbols-outlined text-info-600 text-[17px]">forward_to_inbox</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <h4 class="font-body-strong text-caption text-text-dominant">Memerlukan Jawaban Pengurus</h4>
                                        <p class="font-caption text-micro text-text-muted leading-tight mt-0.5">
                                            Teruskan pertanyaan ini ke meja Pengurus Pondok agar mendapat jawaban resmi &amp; bebas spekulasi.
                                        </p>
                                    </div>
                                </div>
                                <form method="POST" action="<?= url('/santri/escalate') ?>">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="conversation_id" value="<?= (int) $msg['id'] ?>"/>
                                    <input type="hidden" name="question_text" value="<?= e($msg['message']) ?>"/>
                                    <input type="hidden" name="category" value="<?= e($msg['topic'] === 'syahriah' ? 'finansial' : 'sarpras') ?>"/>
                                    <button type="submit" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-caption flex items-center justify-center gap-2 transition-colors shadow-sm">
                                        <span class="material-symbols-outlined text-[17px]">send</span>
                                        <span>Kirim Tiket Eskalasi ke Pengurus</span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <!-- Micro Feedback Row -->
                        <div class="flex items-center justify-between pt-1">
                            <div class="flex items-center gap-1.5">
                                <form method="POST" action="<?= url('/santri/feedback') ?>">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="conversation_id" value="<?= (int) $msg['id'] ?>"/>
                                    <input type="hidden" name="feedback" value="helpful"/>
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-caption text-micro transition-colors <?= $msg['feedback'] === 'helpful' ? 'bg-success-50 text-success-600 font-semibold' : 'bg-surface-muted hover:bg-surface-border text-text-dominant' ?>">
                                        <span class="material-symbols-outlined text-[13px]">thumb_up</span>
                                        <span>Sesuai</span>
                                    </button>
                                </form>
                                <a href="<?= url('/santri?tab=izin') ?>" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-muted hover:bg-surface-border text-text-dominant font-caption text-micro transition-colors">
                                    <span class="material-symbols-outlined text-[13px]">forum</span>
                                    <span>Tiket Saya</span>
                                </a>
                            </div>
                            <form method="POST" action="<?= url('/santri/feedback') ?>">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="conversation_id" value="<?= (int) $msg['id'] ?>"/>
                                <input type="hidden" name="feedback" value="flagged"/>
                                <button type="submit" title="Laporkan ketidaksesuaian" class="transition-colors <?= $msg['feedback'] === 'flagged' ? 'text-warning-600' : 'text-text-muted hover:text-warning-600' ?>">
                                    <span class="material-symbols-outlined text-[16px]">flag</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <div id="bottom-thread"></div>
    </section>

    <!-- 3. Sticky Bottom Input Bar -->
    <aside aria-label="Input Pertanyaan Santri" class="fixed bottom-16 left-0 right-0 z-40 bg-surface-muted/95 backdrop-blur-md pt-2 pb-2 px-space-md">
        <div class="max-w-2xl mx-auto flex flex-col gap-1.5">
            <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
                <button type="button" onclick="fillAndAsk('Jadwal pengajian Madrasah Diniyah dan Maulid Diba malam Jumat')" class="px-2.5 py-1 rounded-full bg-surface-pure hover:bg-primary-50 text-text-muted font-caption text-micro shadow-sm whitespace-nowrap flex items-center gap-1 flex-shrink-0">
                    <span class="material-symbols-outlined text-[13px] text-primary-700">schedule</span>
                    <span>Jadwal Pengajian</span>
                </button>
                <button type="button" onclick="fillAndAsk('Apa sanksi membawa HP lebih dari satu di pondok?')" class="px-2.5 py-1 rounded-full bg-surface-pure hover:bg-primary-50 text-text-muted font-caption text-micro shadow-sm whitespace-nowrap flex items-center gap-1 flex-shrink-0">
                    <span class="material-symbols-outlined text-[13px] text-primary-700">gavel</span>
                    <span>Kode Etik 2026</span>
                </button>
                <button type="button" onclick="fillAndAsk('Apakah boleh sewa sound system aula pondok untuk acara angkatan?')" class="px-2.5 py-1 rounded-full bg-surface-pure hover:bg-primary-50 text-text-muted font-caption text-micro shadow-sm whitespace-nowrap flex items-center gap-1 flex-shrink-0">
                    <span class="material-symbols-outlined text-[13px] text-warning-600">help</span>
                    <span>Uji Pertanyaan Luar SOP</span>
                </button>
            </div>

            <form method="POST" action="<?= url('/santri/ask') ?>" id="santri-chat-form" class="bg-surface-pure rounded-full shadow-md p-1.5 flex items-center gap-2 border border-surface-border">
                <?= Auth::csrfField() ?>
                <div class="pl-2 flex items-center justify-center text-text-muted">
                    <span class="material-symbols-outlined text-[20px]">search</span>
                </div>
                <input id="santri-question-input" name="question" type="text" required
                       aria-label="Ketik pertanyaan untuk asisten AIKA"
                       placeholder="Tanyakan aturan, piket, atau tagihan pribadi..."
                       class="flex-1 bg-transparent border-0 outline-none font-body-default text-caption text-text-dominant placeholder:text-text-muted/60 min-w-0"/>
                <button type="submit" aria-label="Kirim Pertanyaan"
                        class="w-10 h-10 rounded-full bg-primary-700 hover:bg-primary-600 text-on-primary flex items-center justify-center transition-colors shadow-sm flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]">arrow_upward</span>
                </button>
            </form>
            <p class="text-center font-caption text-micro text-text-muted">
                AIKA hanya menjawab berdasarkan dokumen yang disetujui Pengurus Al Barokah.
            </p>
        </div>
    </aside>
</div>

<!-- Modal Konfirmasi Pembayaran ke Bendahara -->
<div id="modal-confirm-billing" data-modal-backdrop class="hidden fixed inset-0 z-[70] bg-text-dominant/40 backdrop-blur-xs items-center justify-center p-space-md">
    <div class="bg-surface-pure rounded-2xl shadow-xl w-full max-w-md overflow-hidden animate-modal-pop">
        <div class="px-space-lg py-space-md bg-primary-900 text-surface-pure flex items-center justify-between">
            <h3 class="font-body-strong text-subheading font-semibold">Konfirmasi Pembayaran ke Bendahara</h3>
            <button type="button" onclick="AIKA.closeModal('modal-confirm-billing')" class="w-8 h-8 rounded-lg bg-primary-700/60 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <form method="POST" action="<?= url('/santri/confirm-billing') ?>" class="p-space-lg flex flex-col gap-space-md">
            <?= Auth::csrfField() ?>
            <p class="font-caption text-caption text-text-muted">
                Pesan ini dikirim secara privat ke meja <strong class="text-text-dominant">Ust. Hanif (Bendahara)</strong> untuk rekonsiliasi manual.
            </p>
            <div>
                <label class="block font-body-strong text-caption text-text-dominant mb-1">Metode Pembayaran</label>
                <select name="method" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default">
                    <option>Tunai ke Kantor Bendahara (Ust. Hanif)</option>
                    <option>Transfer Rekening Resmi BSI Pesantren</option>
                </select>
            </div>
            <div>
                <label class="block font-body-strong text-caption text-text-dominant mb-1">Catatan / Waktu Penyerahan</label>
                <textarea name="note" rows="3" placeholder="Misal: InsyaAllah diserahkan ba'da Ashar hari ini bersama wali santri..." class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong">
                Kirim Konfirmasi Privat
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('santri-chat-form');
    const input = document.getElementById('santri-question-input');
    const thread = document.getElementById('chat-thread');
    const bottomMarker = document.getElementById('bottom-thread');
    if (!form || !input || !thread || !bottomMarker) return;

    const csrfField = () => form.querySelector('input[name="_csrf"]')?.value || '';
    const escapeHtml = (str) => {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    };
    const formatAikaHtml = (text) => {
        return escapeHtml(text)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\n/g, '<br>');
    };
    const scrollToBottom = (force = false) => {
        const distFromBottom = document.documentElement.scrollHeight - (window.scrollY + window.innerHeight);
        if (force || distFromBottom < 260) {
            bottomMarker.scrollIntoView({ behavior: 'smooth', block: 'end' });
        }
    };

    const appendUserBubble = (text, timeWib) => {
        const wrap = document.createElement('div');
        wrap.className = 'flex flex-col items-end gap-1';
        wrap.innerHTML = `
            <div class="max-w-[85%] bg-surface-pure border border-surface-border rounded-2xl rounded-br-sm px-space-md py-space-sm shadow-sm">
                <p class="font-body-default text-body-default text-text-dominant">${escapeHtml(text).replace(/\n/g, '<br>')}</p>
            </div>
            <div class="flex items-center gap-1 pr-1">
                <span class="font-label-code text-micro text-text-muted">${escapeHtml(timeWib)}</span>
                <span class="material-symbols-outlined text-[13px] text-primary-700">done_all</span>
            </div>
        `;
        thread.insertBefore(wrap, bottomMarker);
    };

    const appendThinkingBubble = () => {
        const el = document.createElement('div');
        el.id = 'aika-thinking-indicator';
        el.className = 'flex flex-col items-start gap-space-xs';
        el.innerHTML = `
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-full bg-primary flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-on-primary text-[14px]">auto_awesome</span>
                </div>
                <span class="font-body-strong text-caption text-primary-900">AIKA Al Barokah</span>
            </div>
            <div class="bg-surface-pure rounded-2xl rounded-tl-sm px-4 py-3 shadow-sm inline-flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-primary-600 animate-bounce" style="animation-delay:0ms;"></span>
                <span class="w-2 h-2 rounded-full bg-primary-600 animate-bounce" style="animation-delay:150ms;"></span>
                <span class="w-2 h-2 rounded-full bg-primary-600 animate-bounce" style="animation-delay:300ms;"></span>
            </div>
        `;
        thread.insertBefore(el, bottomMarker);
        return el;
    };

    const appendAikaBubble = (ai) => {
        const wrap = document.createElement('div');
        wrap.className = 'flex flex-col items-start gap-space-xs';
        let badgeHtml = '';
        if (ai.answer_status === 'not_found') {
            badgeHtml = `<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-info-50 text-info-600 font-micro text-micro w-fit font-semibold"><span class="material-symbols-outlined text-[14px]">help</span><span>Belum Tersedia di Sumber Resmi</span></div>`;
        } else if (ai.answer_status === 'financial_private') {
            badgeHtml = `<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-critical-50 text-critical-600 font-micro text-micro w-fit font-semibold"><span class="material-symbols-outlined text-[14px]">lock</span><span>Privasi Finansial Terproteksi</span></div>`;
        }

        let escalateHtml = '';
        if (ai.answer_status === 'not_found') {
            escalateHtml = `
                <div class="rounded-xl bg-surface-muted p-space-sm flex flex-col gap-2">
                    <div class="flex items-start gap-2">
                        <div class="w-7 h-7 rounded-lg bg-info-50 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-info-600 text-[17px]">forward_to_inbox</span>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <h4 class="font-body-strong text-caption text-text-dominant">Memerlukan Jawaban Pengurus</h4>
                            <p class="font-caption text-micro text-text-muted leading-tight mt-0.5">Teruskan pertanyaan ini ke meja Pengurus Pondok agar mendapat jawaban resmi.</p>
                        </div>
                    </div>
                    <form method="POST" action="<?= url('/santri/escalate') ?>">
                        <input type="hidden" name="_csrf" value="${escapeHtml(csrfField())}"/>
                        <input type="hidden" name="conversation_id" value="${Number(ai.id)}"/>
                        <input type="hidden" name="question_text" value="${escapeHtml(ai.message)}"/>
                        <input type="hidden" name="category" value="${ai.topic === 'syahriah' ? 'finansial' : 'sarpras'}"/>
                        <button type="submit" class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-caption flex items-center justify-center gap-2 transition-colors shadow-sm">
                            <span class="material-symbols-outlined text-[17px]">send</span>
                            <span>Kirim Tiket Eskalasi ke Pengurus</span>
                        </button>
                    </form>
                </div>
            `;
        }

        wrap.innerHTML = `
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-full bg-primary flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-on-primary text-[14px]">auto_awesome</span>
                </div>
                <span class="font-body-strong text-caption text-primary-900">AIKA Al Barokah</span>
                <span class="font-label-code text-micro text-text-muted">${escapeHtml(ai.created_at_wib)}</span>
            </div>
            <div class="w-full bg-surface-pure rounded-2xl rounded-tl-sm p-space-md shadow-sm flex flex-col gap-space-sm">
                ${badgeHtml}
                <div class="font-body-default text-body-default text-text-dominant leading-relaxed space-y-1.5">${formatAikaHtml(ai.message)}</div>
                ${escalateHtml}
                <div class="flex items-center justify-between pt-1">
                    <div class="flex items-center gap-1.5">
                        <a href="<?= url('/santri?tab=izin') ?>" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-muted hover:bg-surface-border text-text-dominant font-caption text-micro transition-colors">
                            <span class="material-symbols-outlined text-[13px]">forum</span>
                            <span>Tiket Saya</span>
                        </a>
                    </div>
                </div>
            </div>
        `;
        thread.insertBefore(wrap, bottomMarker);
    };

    let sending = false;
    const sendQuestion = async (questionText) => {
        if (sending || !questionText.trim()) return;
        sending = true;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const nowLabel = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        appendUserBubble(questionText, nowLabel);
        input.value = '';
        const thinkingEl = appendThinkingBubble();
        scrollToBottom(true);

        try {
            const fd = new FormData();
            fd.append('_csrf', csrfField());
            fd.append('question', questionText);

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });
            const rawText = await resp.text();
            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                data = null;
            }
            thinkingEl.remove();

            if (!data) {
                const msg = resp.redirected || resp.status === 403 || resp.status === 419
                    ? 'Sesi Anda telah berakhir atau token keamanan kedaluwarsa. Silakan muat ulang halaman.'
                    : `Server mengembalikan respons tidak valid (HTTP ${resp.status}). Silakan muat ulang halaman.`;
                appendAikaBubble({
                    id: 0,
                    message: msg,
                    topic: 'error',
                    answer_status: 'error',
                    created_at_wib: nowLabel,
                });
            } else if (!resp.ok || !data.ok) {
                appendAikaBubble({
                    id: 0,
                    message: data.error || `Permintaan gagal (HTTP ${resp.status}). Silakan coba lagi.`,
                    topic: 'error',
                    answer_status: 'error',
                    created_at_wib: nowLabel,
                });
            } else {
                appendAikaBubble(data.ai_message);
            }
        } catch (err) {
            thinkingEl.remove();
            appendAikaBubble({
                id: 0,
                message: 'Maaf, koneksi terputus saat menghubungi server AIKA. Silakan periksa jaringan Anda dan coba lagi.',
                topic: 'error',
                answer_status: 'error',
                created_at_wib: nowLabel,
            });
        } finally {
            sending = false;
            form.dataset.submitting = '0';
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-70', 'cursor-wait');
                const icon = submitBtn.querySelector('.material-symbols-outlined');
                if (icon) {
                    icon.textContent = 'arrow_upward';
                    icon.classList.remove('animate-spin');
                }
            }
            scrollToBottom(false);
            input.focus();
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        e.stopImmediatePropagation();
        sendQuestion(input.value);
    }, true);

    window.fillAndAsk = function (text) {
        sendQuestion(text);
    };
})();
</script>

<?php elseif ($tab === 'sop'): ?>
<!-- TAB ARSIP SOP -->
<div class="p-space-md flex flex-col gap-space-md">
    <div>
        <h2 class="font-headline-sm text-headline-sm text-primary-900">Arsip Dokumen &amp; SOP Resmi</h2>
        <p class="font-caption text-caption text-text-muted">Hanya dokumen berstatus <strong>Aktif &amp; Disahkan</strong> yang digunakan sebagai rujukan AIKA.</p>
    </div>
    <div class="flex flex-col gap-space-sm">
        <?php foreach ($activeDocs as $doc): ?>
            <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border flex flex-col gap-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                        </div>
                        <div>
                            <h3 class="font-body-strong text-body-strong text-primary-900"><?= e($doc['title']) ?></h3>
                            <div class="flex items-center gap-2 flex-wrap mt-0.5">
                                <span class="font-label-code text-micro px-1.5 py-0.5 rounded bg-primary-100 text-primary-700 font-semibold">v<?= e($doc['version']) ?></span>
                                <span class="font-caption text-micro text-text-muted"><?= e($doc['category']) ?> • <?= e($doc['audience']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php component('status_badge', ['status' => 'active', 'label' => 'Aktif']); ?>
                </div>
                <p class="font-caption text-caption text-text-muted"><?= e($doc['changelog']) ?></p>
                <div class="flex items-center justify-between pt-2 border-t border-surface-border">
                    <span class="font-label-code text-micro text-text-muted">Efektif: <?= e(tgl_indo($doc['effective_date'])) ?> • <?= e($doc['approver_name'] ?? 'Lurah') ?></span>
                    <a href="<?= url('/documents/download?id=' . (int) $doc['id']) ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 font-caption text-caption font-semibold">
                        <span class="material-symbols-outlined text-[15px]">download</span>
                        <span>Buka PDF</span>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php elseif ($tab === 'izin'): ?>
<!-- TAB PERIZINAN & TIKET ESKALASI -->
<div class="p-space-md flex flex-col gap-space-md">
    <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border">
        <h2 class="font-headline-sm text-headline-sm text-primary-900">Ajukan Permohonan Izin / Tiket Eskalasi</h2>
        <p class="font-caption text-caption text-text-muted mt-0.5 mb-space-md">Gunakan formulir ini untuk izin mendadak, klarifikasi piket, sarpras, atau konsultasi privat syahriah.</p>
        <form method="POST" action="<?= url('/santri/escalate') ?>" class="flex flex-col gap-space-sm">
            <?= Auth::csrfField() ?>
            <div>
                <label class="block font-body-strong text-caption text-text-dominant mb-1">Kategori Permohonan</label>
                <select name="category" class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default">
                    <option value="perizinan">Perizinan / Pulang Darurat (Lurah)</option>
                    <option value="piket">Jadwal Piket &amp; Taklim (Sekretariat)</option>
                    <option value="sarpras">Peminjaman Sarpras &amp; Aula (Lurah)</option>
                    <option value="finansial">Konsultasi Syahriah Privat (Khusus Bendahara)</option>
                </select>
            </div>
            <div>
                <label class="block font-body-strong text-caption text-text-dominant mb-1">Uraian Pertanyaan / Permohonan</label>
                <textarea name="question_text" rows="3" required placeholder="Tuliskan detail keperluan atau pertanyaan Anda dengan bahasa yang santun..." class="w-full px-3 py-2 rounded-lg bg-surface-muted border border-surface-border text-body-default"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary-700 hover:bg-primary-600 text-on-primary font-body-strong text-body-strong shadow-sm">
                Kirim Tiket ke Pengurus
            </button>
        </form>
    </div>

    <div>
        <h3 class="font-body-strong text-body-strong text-primary-900 mb-2">Riwayat Tiket Saya (<?= count($myTickets) ?>)</h3>
        <?php if (empty($myTickets)): ?>
            <div class="bg-surface-pure rounded-xl p-space-md text-center font-caption text-caption text-text-muted">Belum ada tiket eskalasi yang Anda kirimkan.</div>
        <?php else: ?>
            <div class="flex flex-col gap-space-sm">
                <?php foreach ($myTickets as $tk): ?>
                    <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <span class="font-label-code text-caption font-bold text-primary-700"><?= e($tk['ticket_code']) ?></span>
                            <?php component('status_badge', ['status' => $tk['status'], 'label' => ucfirst(str_replace('_', ' ', (string) $tk['status']))]); ?>
                        </div>
                        <p class="font-body-default text-body-default text-text-dominant"><?= e($tk['question_text']) ?></p>
                        <?php if (!empty($tk['official_reply'])): ?>
                            <div class="rounded-lg bg-success-50 p-space-sm">
                                <div class="font-micro text-micro text-success-600 font-bold uppercase">Jawaban Resmi (<?= e($tk['resolver_name'] ?? 'Pengurus') ?>):</div>
                                <p class="font-caption text-caption text-primary-900 mt-0.5"><?= nl2br(e($tk['official_reply'])) ?></p>
                            </div>
                        <?php else: ?>
                            <span class="font-caption text-micro text-text-muted">Diteruskan ke meja <?= e(ucfirst((string) $tk['assigned_role'])) ?> • <?= e(waktu_wib($tk['created_at'])) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- TAB KAMAR SANTRI & TAGIHAN PRIBADI -->
<div class="p-space-md flex flex-col gap-space-md">
    <div class="bg-primary-900 text-on-primary rounded-2xl p-space-lg shadow-md flex items-center justify-between">
        <div>
            <span class="font-label-code text-micro px-2 py-0.5 rounded bg-primary-700 text-primary-fixed">NIS <?= e($user['code_id']) ?></span>
            <h2 class="font-headline-sm text-headline-sm text-surface-pure mt-1.5"><?= e($user['name']) ?></h2>
            <p class="font-caption text-caption text-primary-fixed-dim">Kamar <?= e($user['kamar'] ?? '-') ?> • <?= e($user['sub_role_label']) ?></p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-primary-700 flex items-center justify-center font-headline-sm font-bold">
            <?= e(initials((string) $user['name'])) ?>
        </div>
    </div>

    <!-- Rincian Tagihan Pribadi -->
    <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border flex flex-col gap-2">
        <div class="flex items-center justify-between">
            <h3 class="font-body-strong text-body-strong text-primary-900">Status Syahriah Pribadi</h3>
            <span class="material-symbols-outlined text-primary-700 text-[18px]">lock</span>
        </div>
        <?php if ($personalBilling): ?>
            <div class="flex items-center justify-between py-2 border-y border-surface-border">
                <div>
                    <div class="font-body-strong text-caption"><?= e($personalBilling['billing_type']) ?> • <?= e($personalBilling['period']) ?></div>
                    <div class="font-caption text-micro text-text-muted">Jatuh tempo: <?= e(tgl_indo($personalBilling['due_date'])) ?></div>
                </div>
                <div class="text-right">
                    <div class="font-label-code text-body-strong font-bold text-primary-900"><?= e(rupiah($personalBilling['amount'])) ?></div>
                    <?php component('status_badge', ['status' => $personalBilling['payment_status'], 'label' => $personalBilling['payment_status']]); ?>
                </div>
            </div>
        <?php else: ?>
            <p class="font-caption text-caption text-text-muted">Belum ada catatan tagihan pribadi pada periode berjalan.</p>
        <?php endif; ?>
    </div>

    <!-- Jadwal Terindeks -->
    <div class="bg-surface-pure rounded-xl p-space-md shadow-sm border border-surface-border flex flex-col gap-2">
        <h3 class="font-body-strong text-body-strong text-primary-900">Jadwal Kegiatan &amp; Pengajian Aktif</h3>
        <div class="flex flex-col divide-y divide-surface-border">
            <?php foreach ($schedules as $s): ?>
                <div class="py-2.5 flex items-start justify-between gap-2">
                    <div>
                        <div class="font-body-strong text-caption text-text-dominant"><?= e($s['title']) ?></div>
                        <div class="font-caption text-micro text-text-muted"><?= e($s['location']) ?> • <?= e($s['kamar_assigned'] ?: $s['pic_name']) ?></div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-caption text-micro font-semibold text-primary-700"><?= e($s['frequency']) ?></div>
                        <div class="font-label-code text-micro text-text-muted"><?= e($s['time_range']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
