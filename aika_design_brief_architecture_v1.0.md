# AIKA (Asisten Informasi Kepesantrenan Al Barokah)
## Comprehensive Product Design Brief & Architecture Spec (Draft v1.0)

---

### 1. Design Principles (3 Aturan Mutlak)

1. **Amanah & Bersumber Tegas (Verifiable Grounded Truth)**
   *Setiap klaim faktual wajib menyertakan rujukan eksplisit (Nama Dokumen, Bab/Halaman, Tanggal Berlaku).* 
   *UI Rule:* Chatbot AIKA dan dashboard tidak boleh menampilkan jawaban spekulatif. Jika data tidak ada atau terjadi kontradiksi antar dokumen, antarmuka wajib secara transparan menampilkan status "Belum Tersedia di Sumber Resmi" dan menyediakan tombol eskalasi langsung ke pengurus. Tidak ada "hallucination tolerance" pada aturan syariah/pesantren dan data keuangan santri.

2. **Batasan Privasi Berbasis Peran (Strict Role-Partitioned Visibility)**
   *Data sensitif (khususnya riwayat tunggakan, nominal syahriah, dan catatan privat pengurus) tidak boleh bocor lintas peran.*
   *UI Rule:* Pengurus Lurah memantau agregat/tata kelola dan persetujuan kebijakan; Sekretaris mengelola korpus dokumen & jadwal; Bendahara memegang kendali eksklusif modul keuangan; Santri hanya dapat mengakses data tagihannya sendiri. Tidak ada halaman atau komponen tabel keuangan publik.

3. **Kesejukan Pesantren yang Ringkas & Menenangkan (Adab, Kejelasan & Aksesibilitas)**
   *Santri dan pengurus mengakses sistem di sela rutinitas pengajian, piket, dan jam padat pondok.*
   *UI Rule:* Bahasa antarmuka mengedepankan kesantunan (adab kepesantrenan), tipografi berlegibilitas tinggi tanpa ornamen kaligrafi berlebihan yang mengorbankan keterbacaan pada layar ponsel santri (low-end smartphone Android). Alur dirancang to-the-point tanpa multi-step wizards yang membingungkan.

---

### 2. Visual Direction

* **Mood & Atmosfer:**
  * *Bersahaja, Sejuk, Tepercaya, dan Terstruktur (Islamic Academic Modern).*
  * Nuansa hijau daun tua (Islamic forest green) yang melambangkan tradisi keilmuan dan ketenteraman pesantren, dipadukan dengan aksen emas hangat (sand/ochre) untuk elemen tindakan dan kehangatan personal, serta neutral warm-gray/slate yang bersih agar dashboard pengurus terasa seperti enterprise tool modern yang rapi.
* **Referensi Estetika:**
  * *Linear & Notion* (untuk densitas informasi, kejelasan status badge, dan sistem filter dokumen pada dashboard pengurus).
  * *Gov.uk / Clean Public Service Portals* (untuk legibilitas form verifikasi tagihan dan kejelasan rujukan hukum/SOP).
  * *Telegram / Clean WhatsApp Web UI* (untuk chat layout santri agar familier dan tidak mengintimidasi santri yang terbiasa dengan WhatsApp).
* **Apa yang Dihindari (Anti-Patterns):**
  * *Arabesque / Mandala Pattern Clutter:* Hindari background ornamen islami rumit yang mengganggu keterbacaan teks teks arab/latin.
  * *Karakter Chatbot Kartun Berlebihan:* Hindari maskot kartun yang terlalu ramai atau kekanak-kanakan; AIKA diposisikan sebagai asisten rujukan resmi pesantren.
  * *Fintech Aggressive Patterns:* Hindari warna merah panik yang mencolok atau hitungan mundur (countdown timer) agresif pada pengingat tagihan santri. Format pengingat harus bersifat pemberitahuan santun dan tabayyun (klarifikasi).

---

### 3. Design Tokens

#### A. Palet Warna (Color System)
* **Primary (Emerald Pesantren):**
  * `Primary 900`: `#0F382C` (Deep Pine - Sidebar & Headings pengurus)
  * `Primary 700`: `#1B5E43` (Brand Core - Tombol primer, aksen utama)
  * `Primary 600`: `#237A57` (Hover states, active pill)
  * `Primary 100`: `#E1EFE8` (Subtle tint background untuk tag & badge rujukan)
  * `Primary 50`:  `#F2F8F5` (Card highlight, user bubble background santri)
* **Secondary / Warm Accent (Sands of Al Barokah):**
  * `Accent Gold 700`: `#996800` (Text label warning/tagihan)
  * `Accent Gold 500`: `#D99B16` (Attention badge, pending verification)
  * `Accent Gold 100`: `#FDF3D6` (Status warning container)
* **Neutral & Surfaces:**
  * `Surface Pure`: `#FFFFFF` (Base card surface)
  * `Surface Muted`: `#F8FAF9` (Main app background - warm tinted white)
  * `Surface Border`: `#E2E8E5` (Subtle border dividers)
  * `Text Dominant`: `#1E2925` (High contrast body & title text, WCAG AAA compliant)
  * `Text Muted`: `#5F736A` (Metadata, timestamps, document citations)
* **Semantic System:**
  * `Success 600`: `#1A7F48` | `Success 50`: `#EDF9F1` (Lunas, Dokumen Aktif)
  * `Warning 600`: `#B26200` | `Warning 50`: `#FFF8EB` (Perlu Validasi, Belum Bayar)
  * `Critical 600`: `#BA2525` | `Critical 50`: `#FDF2F2` (Menunggak, Dokumen Usang/Kadaluwarsa)
  * `Info 600`: `#1E658F` | `Info 50`: `#F0F7FC` (Eskalasi Pengurus, Log Catatan)

*Rasional Warna:* Hijau `#1B5E43` mempertahankan identitas visual pesantren nusantara yang menenangkan, kontras dengan latar `#F8FAF9` yang tidak melelahkan mata santri saat membaca dokumen panjang di malam hari.

#### B. Skala Tipografi
* **Font Family:**
  * Primary (UI & Content): `Plus Jakarta Sans` (Font modern karya studio Indonesia, dioptimalkan untuk legibilitas teks digital pada berbagai resolusi layar, memiliki bentuk humanist yang ramah namun formal).
  * Monospace / Code / Nomor Referensi Tagihan: `JetBrains Mono` (untuk ID Tagihan, ID Santri, Versi Dokumen SOP-v2.1).
* **Type Scale:**
  * `Display`: 32px / Line Height 40px / SemiBold (700) - Hero stat dashboard
  * `H1`: 24px / Line Height 32px / SemiBold (600) - Judul Halaman Dashboard & Chat Header
  * `H2`: 20px / Line Height 28px / SemiBold (600) - Judul Panel & Section Card
  * `H3 / Subheading`: 16px / Line Height 24px / Medium (500) - Card titles, table headers
  * `Body Regular`: 14px / Line Height 22px / Regular (400) - Chat bubble body, deskripsi SOP
  * `Body Strong`: 14px / Line Height 22px / SemiBold (600) - Nama santri, status action
  * `Caption / Meta`: 12px / Line Height 16px / Regular (400) - Rujukan dokumen, stempel waktu, label status
  * `Micro`: 10px / Line Height 14px / Medium (500) - Pills/Badge caps

#### C. Spacing Scale (8pt Grid System)
* `space-2` (2px), `space-4` (4px), `space-8` (8px), `space-12` (12px), `space-16` (16px), `space-24` (24px), `space-32` (32px), `space-48` (48px).

#### D. Radii (Corner Radius)
* `radius-sm`: 4px (Tagihan chip, mini badge)
* `radius-md`: 8px (Form input, button, table container)
* `radius-lg`: 12px (Card module, dashboard widget)
* `radius-xl`: 16px (Chat speech bubbles, modal dialogs)
* `radius-full`: 9999px (Avatar, pills status)

#### E. Shadow Tokens
* `shadow-sm`: `0 1px 2px 0 rgba(15, 56, 44, 0.05)` (Input & table rows)
* `shadow-md`: `0 4px 6px -1px rgba(15, 56, 44, 0.08), 0 2px 4px -2px rgba(15, 56, 44, 0.04)` (Card panels)
* `shadow-lg`: `0 12px 24px -4px rgba(15, 56, 44, 0.12)` (Modal dialog preview simulasi pengingat)

---

### 4. Screen Inventory (Arsitektur Layar Lengkap)

1. **SCR-00: Universal Login & Role Switcher Simulation**
   * *Tujuan:* Gerbang otentikasi simulasi multi-aktor (Santri Demo, Lurah, Sekretaris, Bendahara) sesuai kebutuhan PRD.
2. **SCR-01: Chatbot Antarmuka Santri (AIKA Santri Assistant)**
   * *Tujuan:* Antarmuka dialog santri untuk menanyakan SOP/aturan, jadwal piket/kegiatan, melihat rujukan dokumen, mengecek simulasi tagihan pribadi, dan eskalasi ke pengurus.
3. **SCR-02: Dashboard Overview Pengurus (Lurah / Multi-Role Monitor)**
   * *Tujuan:* Helikopter view: metrik dokumen aktif, agenda pesantren minggu ini, jumlah simulasi pengingat tagihan tervalidasi, dan inbox eskalasi pertanyaan belum terjawab.
4. **SCR-03: Dokumen & Basis Pengetahuan (Sekretariat Focus)**
   * *Tujuan:* Manajemen PDF Kode Etik, SOP Keamanan, versining, tanggal efektif, dan kontrol status aktif/nonaktif.
5. **SCR-04: Jadwal Kegiatan & Piket Pesantren (Sekretariat Focus)**
   * *Tujuan:* Ekstraksi dan tabel rujukan jadwal yang disetujui, filter divisi (kebersihan, keamanan, taklim), dan status sinkronisasi.
6. **SCR-05: Pengelolaan Tagihan Syahriah & Pengingat (Bendahara Focus)**
   * *Tujuan:* Verifikasi data uji tagihan santri, filter status (Lunas / Belum Bayar / Menunggak), pembuatan pesan simulasi pengingat pribadi, dan audit persetujuan bendahara.
7. **SCR-06: Monitoring Pertanyaan & Eskalasi Santri (Semua Pengurus)**
   * *Tujuan:* Pelacakan tiket/pertanyaan santri yang tidak terjawab oleh sumber AIKA untuk dijawab manual oleh lurah/sekretaris/bendahara.

---

### 5. User Flows (Langkah Demi Langkah Journey Utama)

#### Flow 1: Santri Bertanya Aturan / Jadwal & Menemukan Rujukan Resmi (US-01, US-02)
1. Santri membuka AIKA pada ponsel (`SCR-01`).
2. Mengetik: *"Bagaimana ketentuan perizinan pulang mendadak?"* atau memilih prompt chip rekomendasi: *[Jadwal Piket Minggu Ini]*.
3. AIKA memproses pencocokan hanya terhadap dokumen aktif (misal `SOP_Perizinan_Santri_2026_v2.pdf`).
4. Chatbot menampilkan bubble respon ringkas dalam bahasa santun + kartu rujukan:
   - Nama Dokumen: `SOP Perizinan Santri Al Barokah`
   - Bagian: `Bab IV Pasal 2: Izin Khusus Pulang Darurat`
   - Berlaku: `November 2026 - Aktif`
5. Santri dapat menekan tombol `[Buka Kutipan Asli]` atau `[Ajukan Pertanyaan Lanjutan]`.

#### Flow 2: Penanganan Pertanyaan di Luar Sumber / Eskalasi Pengurus (US-04, US-08)
1. Santri bertanya mengenai hal yang belum ada di dokumen (misal: *"Berapa biaya sewa sound system aula?"*).
2. AIKA mendeteksi confidence score rendah / nihil di korpus resmi.
3. AIKA menjawab: *"Afwan, informasi mengenai ketentuan tersebut belum tercantum dalam dokumen resmi pesantren yang disahkan."*
4. AIKA menampilkan kartu aksi: `[Eskalasikan ke Pengurus / Lurah]`.
5. Santri klik tombol tersebut; sistem mencatat pertanyaan ke log tiket eskalasi (`SCR-06`) dan memberikan nomor tiket rujukan.

#### Flow 3: Sekretaris Memperbarui Jadwal & Dokumen SOP (US-06)
1. Sekretaris login ke Dashboard (`SCR-03`).
2. Klik tombol `[+ Tambah / Ganti Dokumen]`.
3. Memilih tipe: `SOP Keamanan & Ketertiban`, mengunggah file PDF, mengisi versi (`v2.1`), tanggal berlaku, dan catatan perubahan.
4. Sistem otomatis menonaktifkan versi lama (`v2.0`) menjadi status arsip agar chatbot tidak menggunakan rujukan ganda/bertentangan.
5. Log audit tercatat (`AuditLog: Sekretaris mengunggah SOP v2.1`).

#### Flow 4: Bendahara Meninjau Tagihan & Mengirimkan Simulasi Pengingat Santun (US-03, US-07)
1. Bendahara membuka menu Keuangan Syahriah (`SCR-05`).
2. Melihat tabel santri berstatus *Belum Bayar* untuk periode berjalan (November 2026).
3. Memilih santri (misal: *Ahmad Fauzi - NIS 24012*).
4. Klik `[Buat Simulasi Pengingat]`.
5. Muncul modal preview pesan:
   - Menampilkan rincian: Syahriah Bulanan Rp350.000, Jatuh Tempo: 10 Desember 2026.
   - Disclaimer tegas: *"Simulasi Pesan Internal (Bukan WhatsApp Nyata)"*.
6. Bendahara memvalidasi & klik `[Setujui & Simulasikan Pengiriman]`.
7. Saat akun Santri Ahmad Fauzi membuka chatbot, terdapat kartu notifikasi syahriah pribadi dengan kanal konfirmasi pembayaran tunai/transfer ke bendahara.

---

### 6. Layout & Anatomy per Key Screen

#### SCR-01: AIKA Chatbot Antarmuka Santri (Mobile Viewport ~390px)
* **Header Bar (Sticky 56px):**
  * Logo avatar AIKA (Kubah geometris dengan daun hijau) + Title: *AIKA Al Barokah* + Subtitle: *Asisten Resmi Berbasis SOP*.
  * Status indicator: Chip hijau *Koneksi Terverifikasi (Sumber Resmi)*.
  * Right Action: Tombol ganti akun simulasi santri / reset percakapan.
* **Message Thread Canvas:**
  * System welcome card: *"Assalamu'alaikum, Akhi/Ukhti. Saya asisten informasi Pondok Pesantren Al Barokah. Silakan tanyakan seputar aturan, SOP, jadwal kegiatan, dan jadwal piket."*
  * Quick Prompt Carousel: `[Jadwal Piket Hari Ini]`, `[SOP Izin Keluar]`, `[Ketentuan Syahriah]`, `[Eskalasi Pengurus]`.
  * AI Message Bubble Anatomy:
    1. Teks jawaban ringkas (max 3-4 kalimat to-the-point).
    2. Citation Card (Border hijau tipis, badge buku rujukan, tombol download/baca kutipan).
    3. Action feedback: Helpful / Tidak Sesuai / Butuh Eskalasi.
  * Tagihan Alert Card (jika ada simulasi tagihan aktif untuk santri tersebut).
* **Footer Input Bar (Sticky 68px):**
  * Input field dengan placeholder: *"Tanyakan aturan, piket, atau kegiatan santri..."*
  * Tombol kirim (Primary Emerald Button dengan icon Send).
  * Disclaimer teks kecil: *"AIKA hanya menjawab berdasarkan dokumen yang disetujui Pengurus Al Barokah."*

#### SCR-02: Dashboard Overview Pengurus (Desktop 1440px / 1200px Grid)
* **Sidebar Navigasi Kiri (260px Fixed):**
  * Brand Header: Logo Ponpes Al Barokah + AIKA Admin Portal.
  * Role Badge dinamis: Menampilkan pengguna aktif (misal: *Ust. Mansur - Lurah Pondok* atau *Ust. Hanif - Bendahara*).
  * Navigation Menu:
    - Overview (Semua role)
    - Dokumen & SOP (Sekretaris & Lurah)
    - Jadwal Kegiatan & Piket (Sekretaris)
    - Syahriah & Tagihan (Khusus Bendahara)
    - Eskalasi Pertanyaan (Semua role)
    - Pengaturan Hak Akses (Lurah)
* **Main Content Area:**
  * Top App Bar: Breadcrumbs, indikator periode pesantren (Tahun Ajaran 2026/2027), tombol filter cepat tanggal, avatar profil pengurus.
  * Stat Metric Cards Grid (4 Kolom):
    1. Dokumen Resmi Aktif (misal: 14 Dokumen, 0 Usang).
    2. Jadwal Piket & Taklim Aktif (3 Divisi terbit).
    3. Pertanyaan Butuh Tindak Lanjut (4 Tiket Eskalasi).
    4. Kepatuhan Syahriah / Tagihan Uji (78% Tervalidasi - Khusus Bendahara, disamarkan jika Lurah/Sekretaris).
  * 2-Column Split Section:
    - Kiri (60%): Daftar Pertanyaan Santri Terbaru & Status Jawaban (Terjawab Sesuai Dokumen vs Tidak Ditemukan).
    - Kanan (40%): Feed Aktivitas Dokumen & Ringkasan Perizinan/Jadwal Terbit.

#### SCR-05: Modul Keuangan Syahriah (Bendahara Interface)
* **Top Header & Filter Bar:**
  * Title: *Manajemen Data Uji Syahriah & Simulasi Pengingat*.
  * Filter pills: `Semua`, `Lunas`, `Belum Bayar`, `Menunggak (>30 Hari)`, `Pengingat Terkirim (Simulasi)`.
  * Search bar: Pencarian nama santri, NIS, atau kamar.
  * Action button: `[+ Tambah Data Uji Tagihan]` & `[Generate Batch Reminder]`.
* **Data Table (High-Density):**
  * Kolom: Checkbox, NIS, Nama Santri, Kamar/Komplek, Jenis Tagihan, Periode, Nominal (Rp), Jatuh Tempo, Status Bayar, Status Pengingat, Aksi.
  * Aksi per baris: `[Simulasi Pesan]`, `[Verifikasi Lunas (Manual Tunai/TF)]`.
* **Side-Sheet / Modal Simulasi:**
  * Pratinjau pesan bergaya WhatsApp/Chatbot dengan variabel dinamis: `{nama_santri}`, `{nominal}`, `{periode}`, `{kontak_bendahara}`.
  * Checkbox pengesahan: *"Saya telah memvalidasi bahwa data tagihan di atas sesuai catatan bendahara."*

---

### 7. Component Library & States

1. **`CitationCard` (Komponen Vital AIKA):**
   * *Variants:* `Default` (dokumen aktif), `Warning` (dokumen mendekati revisi), `Offline/Archived` (dokumen lama).
   * *Props:* `documentTitle`, `chapterSection`, `effectiveDate`, `verifiedByBadge`.
   * *States:* Default, Hover, Active, Pressed.

2. **`RoleProtectedContainer`:**
   * *Variants:* `Authorized` (merender child content), `Restricted` (menampilkan empty-lock state: *"Anda tidak memiliki kewenangan Bendahara untuk melihat data keuangan"*).

3. **`ChatMessageBubble`:**
   * *Variants:* `SantriUser` (Right aligned, Primary-50 background, Primary-900 border), `AIKAAssistant` (Left aligned, White background, shadow-sm, includes Citation Slot), `SystemAlert` (Center aligned, Gold-100 background, sand text).
   * *States:* Normal, Loading (Typing skeleton indicator), Escalation-triggered.

4. **`StatusBadge`:**
   * *Pills:*
     - Lunas (`bg-emerald-50 text-emerald-700 border-emerald-200`)
     - Belum Bayar (`bg-amber-50 text-amber-700 border-amber-200`)
     - Menunggak (`bg-rose-50 text-rose-700 border-rose-200`)
     - Draft / Perlu Validasi (`bg-slate-100 text-slate-700`)
     - Simulasi Saja (`bg-purple-50 text-purple-700 border-purple-200`)

5. **`SimulationBanner` (Persistent Watermark Banner):**
   * Banner kuning-keemasan di bagian atas dashboard bendahara dan chat tagihan:
   * *"Mode Simulasi Prototipe: Pesan pengingat tidak mengirimkan WhatsApp nyata dan tidak terhubung ke gateway pembayaran."*

---

### 8. State Matrix (Kondisi Ekstrem & Edge Cases)

| Screen / Modul | Empty State | Loading State | Error State | Success State | Offline State |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **SCR-01 Chatbot** | Ilustrasi buku terbuka + 4 chip rekomendasi topik santri. | Animasi 3 titik berdenyut (typing indicator) + teks *"Mencari di dokumen resmi..."* | Banner merah halus: *"Gagal menghubungkan sistem. Silakan ulangi dalam beberapa saat."* | Kartu jawaban lengkap dengan badge dokumen hijau dan kutipan pasal. | Banner peringatan: *"Mode Luring: Menampilkan catatan tersimpan lokal."* |
| **SCR-03 Dokumen** | Tabel kosong: *"Belum ada PDF yang diunggah. Klik Tambah Dokumen untuk memulai."* | Skeleton rows (5 baris beranimasi shimmer). | *"Gagal memuat berkas. Format file harus PDF maksimal 10MB."* | Banner konfirmasi hijau: *"SOP Keamanan v2.1 berhasil diaktifkan."* | Aksi unggah dinonaktifkan dengan tooltip luring. |
| **SCR-05 Tagihan** | *"Tidak ada data tagihan yang sesuai filter."* | Skeleton table dengan placeholder nominal. | *"Data tidak lengkap: Nominal atau NIS belum terisi. Pengingat dibatalkan."* | *"Simulasi pengingat berhasil disiapkan untuk 12 santri."* | Data tagihan hanya-baca (read-only cached). |

---

### 9. Responsive Behavior & Breakpoints

* **Mobile Phone (360px – 480px):**
  * Target pengguna utama santri (Chatbot AIKA).
  * Viewport terkunci 100dvh untuk mencegah lonjakan keyboard virtual Android.
  * Sidebar pengurus berubah menjadi bottom-sheet drawer navigation dengan hamburger menu.
  * Tabel keuangan pada smartphone berubah menjadi stacked cards (Card per santri).
* **Tablet (768px – 1024px):**
  * Pengurus yang berkeliling pondok membawa tablet/iPad.
  * Sidebar terlipat menjadi icon-only rail (64px width) dengan fly-out tooltip saat disentuh.
  * Grid metrik dashboard bertransformasi menjadi 2x2.
* **Desktop / Laptop (1280px – 1920px):**
  * Lingkungan kerja sekretaris dan bendahara di kantor pondok.
  * Full-expanded sidebar (260px), multi-column data grid dengan sticky headers, pagination, dan panel aksi samping (side-sheet preview).

---

### 10. Accessibility (a11y) & Inklusivitas Pesantren

1. **Color Contrast Compliance (WCAG 2.1 AA & AAA):**
   * Teks utama `#1E2925` pada latar `#FFFFFF` dan `#F8FAF9` menghasilkan rasio kontras **11.2:1** (jauh melampaui standar AAA 7:1).
   * Teks tombol primer putih `#FFFFFF` di atas `#1B5E43` menghasilkan kontras **5.8:1** (lulus standar AA & AAA Large Text).
   * Badge teks peringatan `#996800` di atas `#FDF3D6` memiliki rasio kontras **4.9:1** (lulus AA).
2. **Keyboard Navigation & Focus Order:**
   * Urutan fokus tab logis: `Skip-to-content link` -> `Search / Input field` -> `Action chips` -> `Message thread / Table rows`.
   * Ring fokus visual: Ring ganda `outline: 2px solid #1B5E43; outline-offset: 2px` pada setiap elemen interaktif (button, input, link, checkbox).
3. **Screen Reader & ARIA Roles:**
   * Komponen thread chat menggunakan `role="log"` dengan `aria-live="polite"` sehingga pesan baru terbaca santri tanpa menginterupsi pembacaan saat ini.
   * Setiap rujukan menyertakan atribut: `aria-label="Rujukan resmi: Dokumen SOP Perizinan Bab 4 Halaman 12"`.
   * Tagihan sensitif dilengkapi dengan `aria-describedby` ke catatan hak akses.
4. **Adab & Sensitivitas Bahasa (Content a11y):**
   * Bahasa Indonesia baku namun akrab dengan kultur santri (penggunaan sapaan santun seperti *Afwan*, *Akhi/Ukhti*, *Ustadz/Ustadzah* tanpa mengurangi ketegasan data).
   * Tidak ada penggunaan istilah teknis asing yang rumit (contoh: gunakan istilah *"Rujukan Dokumen"* bukan *"Vector Embedding Retrieval"*).
