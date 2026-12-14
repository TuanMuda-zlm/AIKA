**PRODUCT REQUIREMENTS DOCUMENT**

**AIKA \- Asisten Informasi Kepesantrenan Al Barokah**

Draft V2.0 \| 30 November 2026 \| Konsep Chatbot Simulasi \+ Dashboard Pengurus

| Identitas | Keterangan |
| :---- | :---- |
| Kelompok | Tri Sapta \- Kelompok 7, MI A |
| Anggota | Evan Andhika Fitrianto (025241461083) Nabil Ikinada Munty (025241461081) Zuhda Lembahmanah (025241461072) |
| Mitra | Pondok Pesantren Al Barokah Yogyakarta |
| Unit yang diamati | Kepengurusan pondok: lurah/ketua pengurus, sekretariat, dan bendahara |
| Produk | AIKA \- Asisten Informasi Kepesantrenan Al Barokah |
| Bentuk prototipe | Simulasi chatbot untuk santri dan dashboard |

# **1\. Problem Statement**

Santri Pondok Pesantren Al Barokah memperoleh informasi melalui grup WhatsApp dan komunikasi langsung dengan pengurus. Hasil wawancara menunjukkan adanya pertanyaan berulang mengenai kegiatan, jadwal piket, administrasi, perizinan, dan pembayaran syahriah. Santri juga mengetahui tagihan dengan bertanya langsung kepada bendahara. Bendahara menyampaikan bahwa komunikasi dengan santri yang menunggak belum optimal sehingga alasan tunggakan sulit diketahui.

Selain itu, pengurus pernah menghadapi kesalahpahaman pengumuman dan kerancuan pendataan tabungan santri untuk kegiatan tertentu. Di sisi pembayaran, pencatatan dilakukan melalui AppSheet yang terhubung dengan Google Sheets dan catatan mandiri bendahara; pembayaran dapat dilakukan secara tunai maupun transfer. Informasi ini menunjukkan perlunya penyampaian informasi yang lebih mudah diakses dan pengingat tagihan yang lebih proaktif, tanpa menggantikan sistem serta kewenangan pengurus yang sudah berjalan.

## **Pihak yang terdampak**

* Santri: perlu mencari atau mengonfirmasi kembali informasi kegiatan, aturan, perizinan, dan tagihan syahriah.  
* Lurah/ketua pengurus dan sekretaris: perlu menjaga agar informasi yang disampaikan tetap sesuai arahan, jelas, dan diperbarui.  
* Bendahara: perlu menyampaikan informasi tagihan serta berkomunikasi dengan santri yang menunggak, sambil tetap memverifikasi pembayaran.

## **Rumusan masalah produk**

Bagaimana menyediakan satu layanan informasi yang membantu santri memperoleh jawaban berbasis sumber resmi dan menerima simulasi pengingat tagihan, sekaligus memberi pengurus dashboard dengan hak akses terpisah untuk memperbarui informasi dan menyiapkan pengingat secara terkontrol?

# **2\. Target User \+ 2 Persona**

Target pengguna AIKA terdiri atas santri sebagai penerima layanan dan pengurus pondok sebagai pengelola. Persona berikut merupakan profil representatif berdasarkan peran yang diamati, bukan identitas individu tertentu.

## **Persona 1 \- Santri (pengguna chatbot)**

| Aspek | Deskripsi |
| :---- | :---- |
| Konteks | Santri putra atau putri yang menerima pengumuman melalui WhatsApp dan komunikasi langsung dari pengurus. |
| Tujuan | Menemukan aturan, SOP, jadwal kegiatan, jadwal piket, prosedur perizinan, serta mengetahui tagihan syahriah. |
| Perilaku/kebutuhan | Mengandalkan pengasuh atau pengurus sebagai sumber tepercaya; bertanya jika informasi belum jelas; membutuhkan jawaban yang ringkas dan mudah dipahami. |
| Hambatan | Pertanyaan yang sama dapat berulang; informasi lama sulit dibedakan dari informasi terbaru; untuk mengetahui tagihan saat ini santri bertanya kepada bendahara. |
| Kebutuhan dari AIKA | Chatbot yang menjawab berdasarkan sumber disetujui, menampilkan asal/periode informasi, memberi simulasi pengingat pribadi, dan mengarahkan pertanyaan yang tidak dapat dijawab. |

## **Persona 2 \- Pengurus Pondok (pengelola dashboard)**

| Subperan | Tujuan dan tanggung jawab dalam AIKA | Akses yang diusulkan |
| :---- | :---- | :---- |
| Lurah/ketua pengurus | Memantau informasi yang dikelola, koordinasi alur informasi, dan memastikan materi yang dipublikasikan sesuai arahan pondok. | Dashboard overview; pemantauan; persetujuan/publikasi informasi sesuai kewenangan yang dikonfirmasi. |
| Sekretaris | Memelihara dokumen, informasi kegiatan, jadwal, dan informasi administrasi yang disetujui. | Unggah/perbarui dokumen dan jadwal; melihat pertanyaan yang belum terjawab. |
| Bendahara | Menyiapkan dan memvalidasi data tagihan syahriah serta memeriksa kelayakan pengingat. | Kelola data tagihan; tinjau dan setujui simulasi pengingat; melihat pertanyaan pembayaran. |

# **3\. Goals dan Non-Goals**

## **Goals**

* Menyediakan chatbot simulasi bagi santri untuk memperoleh jawaban tentang aturan, SOP, jadwal kegiatan, dan jadwal piket berdasarkan sumber yang telah diizinkan.  
* Menyediakan dashboard terpusat bagi pengurus untuk mengelola dokumen dan informasi jadwal yang menjadi sumber jawaban AIKA.  
* Menyediakan simulasi pembuatan dan pengingat tagihan syahriah berdasarkan data uji atau data yang telah disetujui dan divalidasi bendahara.  
* Membedakan akun dan hak akses lurah/ketua pengurus, sekretaris, dan bendahara.  
* Mengurangi pertanyaan berulang serta menyediakan eskalasi kepada pengurus atau bendahara ketika informasi tidak tersedia, bertentangan, atau membutuhkan keputusan manusia.  
* Menerapkan prinsip kepercayaan, norma komunitas, dan kesenjangan informasi melalui jawaban bersumber, bahasa yang mudah dipahami, dan rujukan yang dapat diperiksa.

## **Non-Goals**

* Tidak menggantikan pengurus, pengasuh, atau bendahara dalam membuat keputusan dan menetapkan kebijakan.  
* Tidak mengirim pesan WhatsApp secara nyata pada MVP; chatbot merupakan simulasi antarmuka percakapan.  
* Tidak mengintegrasikan AppSheet atau Google Sheets secara langsung pada MVP; data tagihan uji dimasukkan atau diimpor secara terbatas sesuai kemampuan prototipe.  
* Tidak memproses pembayaran, melakukan autodebit, atau mengintegrasikan payment gateway.  
* Tidak membangun sistem akuntansi, sistem administrasi keuangan menyeluruh, atau menggantikan AppSheet/Google Sheets yang sudah digunakan mitra.  
* Tidak menetapkan nominal, jatuh tempo, denda, alokasi dana, atau keringanan pembayaran secara otomatis.  
* Tidak memperlihatkan data tagihan seorang santri kepada santri lain atau kepada pengurus yang tidak memiliki kewenangan.

# **4\. User Stories**

| ID | Sebagai... | Saya ingin... | Supaya... |
| :---- | :---- | :---- | :---- |
| US-01 | Santri | bertanya tentang aturan dan SOP pesantren melalui chatbot | dapat memahami ketentuan tanpa mencari dokumen sendiri. |
| US-02 | Santri | menanyakan jadwal kegiatan dan piket yang berlaku | mengetahui kegiatan atau tugas pada periode yang benar. |
| US-03 | Santri | menerima simulasi pengingat tagihan syahriah pribadi | mengetahui periode, nominal uji, dan tenggat tagihan. |
| US-04 | Santri | mendapat arahan ke pengurus ketika jawaban tidak tersedia atau tagihan tidak sesuai | memperoleh konfirmasi dari pihak berwenang. |
| US-05 | Lurah/ketua pengurus | melihat ringkasan pengelolaan informasi dan aktivitas AIKA | dapat memantau pelaksanaan informasi sesuai kewenangannya. |
| US-06 | Sekretaris | mengunggah atau memperbarui dokumen dan jadwal | chatbot menggunakan sumber informasi yang telah diperiksa. |
| US-07 | Bendahara | memasukkan atau memeriksa data tagihan dan menyetujui simulasi pengingat | informasi tagihan yang ditampilkan sesuai data yang divalidasi. |
| US-08 | Pengurus | melihat daftar pertanyaan yang tidak terjawab atau perlu eskalasi | dapat menindaklanjuti kebutuhan informasi santri. |
| US-09 | Setiap pengurus | mengakses dashboard sesuai akun dan kewenangan | informasi internal dan data pembayaran terlindungi. |

# **5\. Daftar Fitur: MVP / V2 / Nanti**

| Prioritas | Fitur | Ruang lingkup |
| :---- | :---- | :---- |
| MVP | Chatbot tanya jawab dokumen resmi | Menjawab pertanyaan berdasarkan Kode Etik Keamanan dan SOP Keamanan; jawaban menyertakan nama dokumen dan bagian/halaman jika tersedia. |
| MVP | Pencarian jadwal kegiatan dan piket | Menjawab berdasarkan PDF kompilasi jadwal yang telah diperiksa dan disetujui pengurus; menampilkan periode berlaku. |
| MVP | Dashboard pengurus dengan akun terpisah | Menyediakan login simulasi dan hak akses berbeda bagi lurah/ketua pengurus, sekretaris, dan bendahara. |
| MVP | Manajemen sumber informasi dan jadwal | Sekretaris dapat menambah/mengganti dokumen dan jadwal; informasi baru diberi tanggal, versi, dan status berlaku. Persetujuan publikasi mengikuti kewenangan yang disepakati. |
| MVP | Simulasi tagihan dan pengingat syahriah | Bendahara meninjau data uji/yang disetujui, memeriksa penerima dan rincian tagihan, lalu membuat simulasi pesan. Tidak ada WhatsApp nyata. |
| MVP | Monitoring dan eskalasi | Dashboard menampilkan pertanyaan yang tidak terjawab dan permintaan klarifikasi; chatbot mengarahkan santri kepada kontak resmi. |
| V2 | Integrasi AppSheet/Google Sheets | Koneksi baca data yang disetujui setelah struktur kolom, metode akses, dan otorisasi teknis dipastikan. |
| V2 | Pengingat melalui WhatsApp secara nyata | Pengiriman pesan melalui integrasi resmi setelah platform, biaya, persetujuan penerima, dan tata kelola akun ditetapkan. |
| V2 | Status pembayaran pribadi | Santri dapat menanyakan status tagihan miliknya berdasarkan catatan yang telah diverifikasi bendahara. |
| Nanti | Pembayaran digital dan analitik lanjutan | Integrasi payment gateway atau analisis keuangan hanya jika diminta dan disetujui mitra; bukan sasaran prototipe ini. |

# **6\. Functional Requirements Detail per Fitur MVP**

Persyaratan berikut berlaku untuk prototipe simulasi chatbot dan dashboard. Semua fungsi pengiriman, pembaruan, dan persetujuan yang belum terintegrasi dengan sistem mitra harus ditampilkan sebagai simulasi, bukan tindakan nyata.

## **FR-01 \- Login simulasi dan hak akses berbasis peran**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Lurah/ketua pengurus, sekretaris, bendahara, dan santri (akun demonstrasi). |
| Input | Kredensial akun simulasi dan peran pengguna. |
| Proses | Sistem mengenali peran dan menampilkan antarmuka sesuai hak akses. Subperan pengurus memiliki izin berbeda. |
| Output | Santri diarahkan ke chatbot; pengurus diarahkan ke dashboard sesuai subperan. |
| Kriteria penerimaan | Akun bendahara dapat mengakses modul tagihan; akun sekretaris dapat mengelola dokumen/jadwal; akun lurah dapat melihat ringkasan sesuai hak yang disetujui. Pengguna tanpa izin tidak dapat membuka data terbatas. |

## **FR-02 \- Dashboard overview**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Semua peran pengurus, dengan isi panel sesuai hak akses. |
| Input | Status dokumen, jadwal, data pengingat simulasi, dan pertanyaan yang perlu ditindaklanjuti. |
| Proses | Dashboard menampilkan ringkasan yang relevan; data keuangan hanya tampil untuk bendahara/pihak berwenang. |
| Output | Ringkasan sumber aktif, jadwal terbaru, jumlah simulasi pengingat, dan daftar pertanyaan yang perlu ditangani. |
| Kriteria penerimaan | Panel menyesuaikan peran; tidak ada data pembayaran rinci pada akun yang tidak berwenang. |

## **FR-03 \- Manajemen dokumen dan sumber pengetahuan**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Sekretaris atau pengurus yang diberi kewenangan; lurah dapat menyetujui sesuai kebijakan mitra. |
| Input | PDF Kode Etik, SOP, jadwal kegiatan, dan jadwal piket yang telah diizinkan. |
| Proses | Sistem menyimpan judul, kategori, versi, tanggal berlaku, tanggal unggah, pengunggah, dan status aktif/nonaktif. Dokumen lama tidak otomatis menjadi sumber aktif setelah diganti. |
| Output | Daftar sumber pengetahuan yang digunakan chatbot, lengkap dengan status dan periode berlaku. |
| Kriteria penerimaan | Dokumen dapat ditambah/diganti oleh peran berwenang; sumber kedaluwarsa dapat dinonaktifkan; isi aturan tidak diubah saat diproses. |

## **FR-04 \- Manajemen jadwal kegiatan dan piket**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Sekretaris/pengurus yang diberi kewenangan. |
| Input | PDF kompilasi jadwal dari pesan WhatsApp yang telah diperiksa dan disetujui pengurus. |
| Proses | Sistem mengaitkan jadwal dengan kategori, tanggal/periode, versi, dan status berlaku. Pembaruan menggantikan versi lama setelah validasi. |
| Output | Chatbot dapat menjawab pertanyaan jadwal berdasarkan versi yang aktif; dashboard menampilkan sumber dan periode. |
| Kriteria penerimaan | Jawaban sesuai PDF aktif; jadwal lama tidak ditampilkan sebagai jadwal terbaru; jika periode tidak jelas, chatbot meminta konfirmasi. |

## **FR-05 \- Chatbot tanya jawab berbasis sumber**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Santri. |
| Input | Pertanyaan dalam bahasa Indonesia mengenai aturan, SOP, jadwal, atau piket. |
| Sumber | Dokumen dan jadwal yang telah disetujui pengurus. |
| Proses | Sistem mencari bagian sumber yang relevan, menyusun jawaban ringkas, serta menampilkan rujukan. Jika sumber tidak memuat jawaban atau terdapat konflik, sistem tidak menebak. |
| Output | Jawaban beserta nama dokumen/bagian atau periode jadwal; alternatif eskalasi jika tidak tersedia. |
| Kriteria penerimaan | Jawaban sesuai sumber; setiap jawaban faktual memiliki rujukan; pertanyaan di luar sumber ditandai tidak tersedia. |

## **FR-06 \- Pengelolaan data uji tagihan syahriah**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Bendahara. |
| Input | Data uji atau data terbatas yang disetujui: ID santri, jenis tagihan, periode, nominal, jatuh tempo, dan status validasi. |
| Proses | Bendahara memasukkan atau mengimpor data sesuai kemampuan prototipe; sistem memeriksa field wajib dan menandai data yang tidak lengkap. Data aktual tidak ditarik langsung dari AppSheet/Google Sheets pada MVP. |
| Output | Daftar tagihan uji yang dapat dipilih untuk simulasi pengingat. |
| Kriteria penerimaan | Hanya bendahara/pihak berwenang yang dapat melihat dan mengubah rincian tagihan; data tidak lengkap tidak dapat digunakan untuk membuat pengingat. |

## **FR-07 \- Simulasi pembuatan dan pengingat tagihan**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Bendahara menyiapkan/menyetujui; santri menerima tampilan simulasi pada akun demonstrasi. |
| Input | Tagihan uji yang telah divalidasi: penerima, periode, nominal, jatuh tempo, dan status pembayaran. |
| Proses | Sistem menyiapkan pratinjau pesan; bendahara memeriksa penerima dan rincian. Setelah disetujui, sistem mencatat status simulasi. Tidak ada pesan WhatsApp nyata. |
| Output | Pratinjau/pesan simulasi berisi jenis tagihan, periode, nominal, dan jatuh tempo. |
| Kriteria penerimaan | Seluruh rincian sesuai data uji; pengingat ganda dicegah; pesan hanya muncul pada akun santri yang sesuai; sistem tidak menyatakan pembayaran lunas tanpa validasi bendahara. |

## **FR-08 \- Monitoring pertanyaan dan eskalasi**

| Elemen | Requirement |
| :---- | :---- |
| Aktor | Santri; pengurus sebagai penerima tindak lanjut. |
| Pemicu | Jawaban tidak ditemukan, dokumen bertentangan/kedaluwarsa, pertanyaan menyangkut pengecualian, koreksi tagihan, atau sengketa pembayaran. |
| Proses | Chatbot memberi penjelasan keterbatasan, mengategorikan pertanyaan, dan mencatatnya dalam daftar tindak lanjut dashboard. Kontak ditampilkan hanya jika disetujui mitra. |
| Output | Status pertanyaan (terjawab/perlu konfirmasi) dan arahan kepada pengurus/bendahara. |
| Kriteria penerimaan | Pengurus dapat melihat pertanyaan sesuai kewenangan; chatbot tidak membuat keputusan; data sensitif tidak ditampilkan kepada peran yang tidak berhak. |

# **7\. Sketsa Data Model (Entitas \+ Field Kunci)**

Model berikut merupakan rancangan konseptual untuk prototipe. Field dapat disesuaikan setelah dokumen jadwal dan struktur data AppSheet/Google Sheets diperiksa. Untuk demonstrasi awal, gunakan data sintetis atau data yang telah dianonimkan.

| Entitas | Field kunci | Keterangan |
| :---- | :---- | :---- |
| User | user\_id, display\_name, role, sub\_role, student\_id, active\_status | Role: santri/pengurus. Sub-role pengurus: lurah, sekretariat, bendahara. Kredensial demonstrasi tidak menggunakan kata sandi nyata. |
| RolePermission | permission\_id, role, resource, action | Mendefinisikan hak lihat/tambah/ubah/setujui berdasarkan peran. |
| KnowledgeDocument | document\_id, title, type, version, effective\_date, access\_level, approved\_by, verified\_at, status | Metadata Kode Etik, SOP, dan PDF jadwal yang disetujui. |
| ScheduleEntry | schedule\_id, category, date\_or\_period, description, source\_document\_id, validity\_status | Entri jadwal kegiatan/piket yang diturunkan dari PDF aktif. |
| BillingRecord | billing\_id, student\_id, billing\_type, period, amount, due\_date, status, verified\_by, verified\_at | Data tagihan syahriah; akses terbatas. Nilai aktual menunggu ketentuan dari bendahara. |
| ReminderSimulation | reminder\_id, billing\_id, recipient\_user\_id, planned\_at, approval\_status, simulation\_status, message\_content | Catatan pratinjau dan simulasi pengingat; tidak berarti pesan terkirim. |
| ConversationLog | conversation\_id, user\_id, question, topic, source\_ids, answer\_status, escalation\_status, created\_at | Mencatat topik dan status jawaban; hindari menyimpan data sensitif yang tidak diperlukan. |
| AuditLog | log\_id, actor\_user\_id, action, object\_type, object\_id, timestamp | Mencatat perubahan dokumen/jadwal/tagihan dan tindakan persetujuan. |

## **Prinsip relasi dan akses**

* Satu User memiliki satu role utama; role pengurus dapat memiliki sub-role sesuai penugasan mitra.  
* KnowledgeDocument dapat memiliki banyak ScheduleEntry; hanya dokumen aktif dan disetujui yang dipakai untuk jawaban.  
* BillingRecord terhubung ke satu student\_id; ReminderSimulation mengacu pada satu billing record dan satu penerima.  
* Santri hanya dapat melihat informasi tagihan miliknya sendiri. Bendahara mengelola data tagihan; lurah dan sekretaris tidak otomatis mendapat akses ke rincian pembayaran.  
* Setiap perubahan atau persetujuan sumber dan tagihan dicatat pada AuditLog dalam prototipe jika kemampuan teknis memungkinkan.

# **8\. Edge Cases dan Failure States**

| Kondisi | Respons yang diharapkan |
| :---- | :---- |
| Akun tidak memiliki hak akses | Dashboard menolak akses ke menu/data yang tidak diizinkan dan menampilkan pesan akses terbatas. |
| Pertanyaan tidak ditemukan pada sumber | AIKA menyatakan informasi belum tersedia dan mengarahkan santri kepada pengurus. |
| Dokumen atau jadwal kedaluwarsa | AIKA tidak menyajikannya sebagai informasi terbaru; sistem meminta pembaruan/validasi pengurus. |
| Dua sumber memberi informasi berbeda | AIKA tidak memilih sendiri; tampilkan bahwa ada perbedaan dan eskalasikan. |
| PDF jadwal belum tersedia atau periode tidak jelas | Chatbot menyatakan jadwal belum dapat dipastikan; dashboard menandai sumber perlu diperiksa. |
| Data tagihan tanpa nominal/jatuh tempo/ID penerima | Pengingat tidak dibuat; dashboard menandai data belum lengkap untuk diperiksa bendahara. |
| Nama santri sama atau penerima tidak cocok | Gunakan ID unik; hentikan simulasi jika identitas belum dapat dipastikan. |
| Status pembayaran tunai/transfer belum direkonsiliasi | Status tidak diubah menjadi lunas sampai bendahara memverifikasi. |
| Santri meminta tagihan santri lain | Tolak permintaan dan jangan mengungkapkan informasi pihak lain. |
| Pengingat yang sama dijadwalkan dua kali | Periksa log berdasarkan tagihan, periode, dan jenis pengingat untuk mencegah duplikasi. |
| AppSheet/Google Sheets tidak dapat diakses | Pada MVP tidak ada koneksi langsung; jika kelak terintegrasi dan akses gagal, tampilkan status data belum diperbarui. |
| WhatsApp belum terintegrasi | Tampilkan simulasi pada chatbot/dashboard; jangan mengklaim pesan telah terkirim. |
| Pengurus dari role berbeda mengubah data bersamaan | Tampilkan versi/waktu perubahan dan minta pengguna memuat ulang atau menyelesaikan konflik; aturan detail perlu ditentukan saat implementasi. |
| Santri menyampaikan alasan tunggakan/permintaan keringanan | Jaga kerahasiaan dan arahkan komunikasi privat kepada bendahara/pihak berwenang; AIKA tidak menyetujui keringanan. |

# **9\. Success Metrics**

Metrik berikut merupakan target awal pengujian prototipe, bukan capaian yang sudah terukur. Target dapat disesuaikan setelah mitra menyepakati skenario uji.

| Metrik | Target awal prototipe | Cara pengujian |
| :---- | :---- | :---- |
| Ketepatan jawaban dokumen | Minimal 90% pertanyaan uji dijawab sesuai dokumen dan mencantumkan rujukan. | Uji daftar pertanyaan Kode Etik dan SOP dengan kunci jawaban yang diperiksa pengurus. |
| Penanganan pertanyaan di luar sumber | 100% pertanyaan yang tidak didukung sumber ditandai tidak tersedia/diarahkan kepada pengurus. | Uji pertanyaan di luar cakupan dokumen dan jadwal. |
| Ketepatan informasi jadwal | 100% jawaban uji cocok dengan PDF jadwal yang dinyatakan berlaku. | Bandingkan jawaban chatbot dengan jadwal rujukan terbaru. |
| Ketepatan simulasi tagihan | 100% penerima, periode, nominal, dan jatuh tempo sama dengan data uji tervalidasi. | Bandingkan pratinjau pengingat dengan dataset uji. |
| Keberhasilan pembatasan hak akses | 0 akses tidak sah terhadap menu atau data terbatas. | Uji akun lurah, sekretaris, bendahara, dan santri pada menu yang berbeda. |
| Pencegahan kebocoran data pembayaran | 0 kasus akun santri melihat tagihan santri lain. | Uji dengan minimal dua akun santri demonstrasi. |
| Kegunaan dashboard | Setiap peran dapat menyelesaikan tugas sesuai kewenangannya dalam skenario uji. | Uji tugas: sekretaris memperbarui jadwal, bendahara menyiapkan pengingat, lurah memantau ringkasan. |
| Kegunaan bagi pengguna | Mayoritas peserta uji menilai chatbot dan dashboard mudah dipahami. | Uji coba singkat dan kumpulkan umpan balik santri/pengurus. |

# **10\. Open Questions**

Pertanyaan berikut harus dikonfirmasi sebelum fitur terkait diterapkan di luar simulasi. Requirement yang belum diketahui tidak diasumsikan dalam PRD ini.

1. Peran apa yang secara resmi boleh menyetujui dan memublikasikan dokumen/jadwal, dan apakah pembagian hak akses dashboard untuk lurah, sekretaris, serta bendahara sudah sesuai kebijakan pesantren?  
2. Apakah PDF jadwal kegiatan dan piket sudah final, memiliki periode berlaku, dan disetujui sebagai versi aktif? Bagaimana pembaruannya jika terjadi perubahan?  
3. Berapa nominal syahriah yang berlaku, apakah berbeda menurut kategori santri, kapan jatuh temponya, dan seberapa sering pengingat harus diberikan?  
4. Kolom apa saja yang tersedia di AppSheet/Google Sheets, apakah data dapat diekspor/diintegrasikan, dan siapa yang berwenang memberikan akses teknis?  
5. Bagaimana pembayaran tunai dan transfer diverifikasi, kapan status dinyatakan lunas, dan apakah setiap pengingat perlu disetujui bendahara?  
6. Apa arti operasional fixed cost dan variable cost dalam proses pembayaran, serta apakah informasi tersebut relevan untuk disampaikan kepada santri?  
7. Kanal eskalasi apa yang boleh ditampilkan kepada santri, dan bagaimana aturan penggunaan, penyimpanan, serta pembatasan akses data/log ditetapkan?  
8. Platform apa yang dipakai untuk prototipe chatbot dan dashboard; jika kelak terhubung ke WhatsApp, siapa pemilik akun, penanggung biaya, dan pengelola persetujuan penerima pesan?