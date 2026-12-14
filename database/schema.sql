-- AIKA (Asisten Informasi Kepesantrenan Al Barokah)
-- Database Schema & Seed Data for Laragon MySQL
-- Host: 127.0.0.1 | Port: 3306 | User: root | Password: ""

CREATE DATABASE IF NOT EXISTS `aika_albarokah`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `aika_albarokah`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `escalation_tickets`;
DROP TABLE IF EXISTS `chat_conversations`;
DROP TABLE IF EXISTS `reminder_simulations`;
DROP TABLE IF EXISTS `billing_records`;
DROP TABLE IF EXISTS `schedule_entries`;
DROP TABLE IF EXISTS `document_sections`;
DROP TABLE IF EXISTS `knowledge_documents`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS (Pengurus & Santri Demo)
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code_id` VARCHAR(30) NOT NULL UNIQUE COMMENT 'NIP Pengurus atau NIS Santri',
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `name` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('santri', 'lurah', 'sekretaris', 'bendahara') NOT NULL DEFAULT 'santri',
    `sub_role_label` VARCHAR(100) NOT NULL DEFAULT 'Santri Mukim',
    `kamar` VARCHAR(80) NULL,
    `module_scopes` VARCHAR(255) NULL,
    `financial_privacy` ENUM('full', 'aggregate', 'denied', 'self_only') NOT NULL DEFAULT 'self_only',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ROLE PERMISSIONS (RBAC Matrix)
CREATE TABLE `role_permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('santri', 'lurah', 'sekretaris', 'bendahara') NOT NULL,
    `module_key` VARCHAR(50) NOT NULL,
    `module_label` VARCHAR(120) NOT NULL,
    `access_level` ENUM('full', 'manage', 'approve', 'aggregate', 'read', 'self_only', 'none') NOT NULL DEFAULT 'none',
    `badge_label` VARCHAR(80) NOT NULL,
    `notes` VARCHAR(255) NULL,
    UNIQUE KEY `uq_role_module` (`role`, `module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. KNOWLEDGE DOCUMENTS (Korpus SOP, Kode Etik, Jadwal Kompilasi)
CREATE TABLE `knowledge_documents` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `doc_code` VARCHAR(50) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `audience` VARCHAR(100) NOT NULL DEFAULT 'Santri Putra & Putri',
    `version` VARCHAR(20) NOT NULL DEFAULT '1.0',
    `file_path` VARCHAR(255) NULL,
    `file_hash` VARCHAR(64) NULL,
    `page_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `effective_date` DATE NULL,
    `expiry_date` DATE NULL,
    `changelog` TEXT NULL,
    `status` ENUM('active', 'pending_approval', 'archived') NOT NULL DEFAULT 'pending_approval',
    `citation_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_by` INT UNSIGNED NULL,
    `approved_by` INT UNSIGNED NULL,
    `verified_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_doc_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_doc_approver` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. DOCUMENT SECTIONS (Grounded Retrieval Chapters/Clauses)
CREATE TABLE `document_sections` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `document_id` INT UNSIGNED NOT NULL,
    `chapter_ref` VARCHAR(150) NOT NULL,
    `section_title` VARCHAR(200) NOT NULL,
    `keywords` TEXT NOT NULL,
    `content_excerpt` TEXT NOT NULL,
    `full_text` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_section_doc` FOREIGN KEY (`document_id`) REFERENCES `knowledge_documents`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. SCHEDULE ENTRIES (Taklim, Kebersihan, Dapur, Keamanan)
CREATE TABLE `schedule_entries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `schedule_code` VARCHAR(50) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `subtitle` VARCHAR(200) NULL,
    `division` ENUM('taklim', 'kebersihan', 'dapur', 'keamanan') NOT NULL,
    `target_audience` VARCHAR(100) NOT NULL DEFAULT 'Santri Putra & Putri',
    `frequency` VARCHAR(100) NOT NULL,
    `time_range` VARCHAR(100) NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `pic_name` VARCHAR(120) NOT NULL,
    `kamar_assigned` VARCHAR(150) NULL,
    `source_document_id` INT UNSIGNED NULL,
    `raw_wa_text` TEXT NULL,
    `sync_status` ENUM('indexed', 'review', 'archived') NOT NULL DEFAULT 'review',
    `citation_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sched_doc` FOREIGN KEY (`source_document_id`) REFERENCES `knowledge_documents`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sched_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. BILLING RECORDS (Syahriah - Strict Bendahara Partition)
CREATE TABLE `billing_records` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_user_id` INT UNSIGNED NOT NULL,
    `billing_type` VARCHAR(120) NOT NULL DEFAULT 'Syahriah Bulanan',
    `period` VARCHAR(60) NOT NULL,
    `amount` DECIMAL(12,2) NULL,
    `due_date` DATE NULL,
    `payment_status` ENUM('Lunas', 'Belum Bayar', 'Menunggak', 'Data Tidak Lengkap') NOT NULL DEFAULT 'Belum Bayar',
    `payment_method` VARCHAR(80) NULL,
    `notes` VARCHAR(255) NULL,
    `verified_by` INT UNSIGNED NULL,
    `verified_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bill_student` FOREIGN KEY (`student_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bill_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. REMINDER SIMULATIONS (No real WhatsApp sent)
CREATE TABLE `reminder_simulations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `billing_id` INT UNSIGNED NOT NULL,
    `recipient_user_id` INT UNSIGNED NOT NULL,
    `period` VARCHAR(60) NOT NULL,
    `message_content` TEXT NOT NULL,
    `approval_status` ENUM('draft', 'approved') NOT NULL DEFAULT 'draft',
    `simulation_status` ENUM('ready', 'simulated_sent') NOT NULL DEFAULT 'ready',
    `approved_by` INT UNSIGNED NULL,
    `sent_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_reminder_no_duplicate` (`billing_id`, `period`),
    CONSTRAINT `fk_rem_bill` FOREIGN KEY (`billing_id`) REFERENCES `billing_records`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rem_recipient` FOREIGN KEY (`recipient_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rem_approver` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. CHAT CONVERSATIONS (SCR-01 & Live Feed)
CREATE TABLE `chat_conversations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `sender_type` ENUM('santri', 'aika', 'pengurus') NOT NULL,
    `message` TEXT NOT NULL,
    `topic` VARCHAR(80) NULL,
    `matched_document_id` INT UNSIGNED NULL,
    `matched_section_id` INT UNSIGNED NULL,
    `confidence_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `answer_status` ENUM('verified', 'not_found', 'escalated', 'financial_private') NOT NULL DEFAULT 'verified',
    `feedback` ENUM('none', 'helpful', 'flagged') NOT NULL DEFAULT 'none',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_chat_doc` FOREIGN KEY (`matched_document_id`) REFERENCES `knowledge_documents`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_chat_sec` FOREIGN KEY (`matched_section_id`) REFERENCES `document_sections`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ESCALATION TICKETS (SCR-06)
CREATE TABLE `escalation_tickets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_code` VARCHAR(30) NOT NULL UNIQUE,
    `student_user_id` INT UNSIGNED NOT NULL,
    `conversation_id` INT UNSIGNED NULL,
    `category` ENUM('sarpras', 'perizinan', 'piket', 'finansial', 'lainnya') NOT NULL DEFAULT 'lainnya',
    `assigned_role` ENUM('lurah', 'sekretaris', 'bendahara') NOT NULL DEFAULT 'lurah',
    `priority` ENUM('urgent', 'normal') NOT NULL DEFAULT 'normal',
    `question_text` TEXT NOT NULL,
    `ai_detection_note` VARCHAR(255) NULL,
    `status` ENUM('open', 'in_review', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    `official_reply` TEXT NULL,
    `sync_to_sop_draft` TINYINT(1) NOT NULL DEFAULT 0,
    `resolved_by` INT UNSIGNED NULL,
    `resolved_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_esc_student` FOREIGN KEY (`student_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_esc_conv` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_esc_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. AUDIT LOGS (Immutable Activity & Security Trail)
CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `actor_user_id` INT UNSIGNED NULL,
    `action` VARCHAR(80) NOT NULL,
    `object_type` VARCHAR(60) NOT NULL,
    `object_id` VARCHAR(60) NULL,
    `severity` ENUM('info', 'success', 'warning', 'critical') NOT NULL DEFAULT 'info',
    `description` TEXT NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL DEFAULT '127.0.0.1',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- SEED DATA
-- Password demo semua akun: aika2026
-- =========================================================================

INSERT INTO `users` (`id`, `code_id`, `username`, `name`, `password_hash`, `role`, `sub_role_label`, `kamar`, `module_scopes`, `financial_privacy`, `is_active`) VALUES
(1, 'PND-001', 'lurah', 'Ust. Mansur', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'lurah', 'Lurah Pondok Utama', NULL, 'Overview,SOP Review,Disposisi Eskalasi,Hak Akses', 'aggregate', 1),
(2, 'PND-004', 'sekretaris', 'Ust. Zaid', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'sekretaris', 'Sekretaris Pondok', NULL, 'Dokumen & SOP,Jadwal Piket,Ekstraksi WA', 'denied', 1),
(3, 'PND-007', 'bendahara', 'Ust. Hanif', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'bendahara', 'Bendahara Utama', NULL, 'Syahriah Penuh,Validasi Bayar,Keringanan Syahriah', 'full', 1),
(4, 'PND-012', 'keputrian', 'Ustzh. Maryam', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'sekretaris', 'Divisi Keputrian', NULL, 'Piket Dapur Putri,Eskalasi Khusus', 'denied', 1),
(5, 'PND-015', 'staf_sekretariat', 'Ust. Fauzi', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'sekretaris', 'Staf Sekretariat', NULL, 'Draft SOP Santri,Viewer Jadwal', 'denied', 1),
(6, '24012', 'santri', 'Ahmad Fauzi', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putra', 'Umar 04', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1),
(7, '24045', 'fikri', 'Fikri Ramadhan', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putra', 'Abu Bakar 02', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1),
(8, '24089', 'zaid_santri', 'Zaid Abdullah', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putra', 'Ali 01', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1),
(9, '24031', 'wildan', 'Wildan Hakim', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putra', 'Utsman 03', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1),
(10, '24102', 'uji05', 'Santri Uji #05', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putra', 'Bilal 01', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1),
(11, '24019', 'aisyah', 'Siti Aisyah', '$2y$10$lQgKTXokknkxjlse.CcHeumgtwzUveNrQlfvWsQtdpKHh4.w2SCrW', 'santri', 'Santri Mukim Putri', 'Khadijah 02', 'Chatbot AIKA,Tagihan Diri', 'self_only', 1);

INSERT INTO `role_permissions` (`role`, `module_key`, `module_label`, `access_level`, `badge_label`, `notes`) VALUES
('lurah', 'overview', 'Dashboard Overview (FR-02)', 'full', 'Akses Penuh', 'Pantauan multi-peran dan ringkasan amanah'),
('sekretaris', 'overview', 'Dashboard Overview (FR-02)', 'read', 'Ringkasan Operasional', 'Tanpa rincian keuangan individu'),
('bendahara', 'overview', 'Dashboard Overview (FR-02)', 'read', 'Ringkasan & Kas', 'Menampilkan metrik kepatuhan syahriah'),
('santri', 'overview', 'Dashboard Overview (FR-02)', 'none', 'DILARANG (403)', 'Santri diarahkan ke antarmuka mobile SCR-01'),

('lurah', 'documents', 'Dokumen & SOP (FR-03)', 'approve', 'Validasi / Final', 'Mengesahkan draf SOP menjadi aktif'),
('sekretaris', 'documents', 'Dokumen & SOP (FR-03)', 'manage', 'Unggah & Kelola', 'Mengunggah dan mengelola korpus dokumen'),
('bendahara', 'documents', 'Dokumen & SOP (FR-03)', 'read', 'Baca Saja', 'Melihat dokumen SOP resmi'),
('santri', 'documents', 'Dokumen & SOP (FR-03)', 'read', 'Tanya via AIKA', 'Mengakses kutipan dan PDF aktif'),

('lurah', 'schedules', 'Jadwal & Piket (FR-04)', 'approve', 'Tinjau & Audit', 'Audit sinkronisasi jadwal pesantren'),
('sekretaris', 'schedules', 'Jadwal & Piket (FR-04)', 'manage', 'Ekstraksi & Edit', 'Kelola jadwal dan parser pesan WA'),
('bendahara', 'schedules', 'Jadwal & Piket (FR-04)', 'read', 'Baca Saja', 'Melihat agenda kegiatan santri'),
('santri', 'schedules', 'Jadwal & Piket (FR-04)', 'read', 'Jadwal Pribadi', 'Bertanya jadwal aktif via AIKA'),

('lurah', 'billing', 'Syahriah & Kas (FR-06/07)', 'aggregate', 'Agregat (Tanpa Rincian)', 'Hanya melihat persentase kepatuhan total'),
('sekretaris', 'billing', 'Syahriah & Kas (FR-06/07)', 'none', 'DILARANG (403)', 'Partisi ketat privasi finansial santri'),
('bendahara', 'billing', 'Syahriah & Kas (FR-06/07)', 'full', 'KELOLA PENUH', 'Otoritas eksklusif tagihan & simulasi pengingat'),
('santri', 'billing', 'Syahriah & Kas (FR-06/07)', 'self_only', 'Hanya Tagihan Diri', 'Tidak dapat melihat tagihan santri lain'),

('lurah', 'escalations', 'Eskalasi Tiket (FR-08)', 'full', 'Kebijakan & Izin', 'Disposisi izin, sarpras, dan kebijakan'),
('sekretaris', 'escalations', 'Eskalasi Tiket (FR-08)', 'manage', 'Tiket SOP/Jadwal', 'Tindak lanjut pertanyaan SOP & jadwal'),
('bendahara', 'escalations', 'Eskalasi Tiket (FR-08)', 'manage', 'Tiket Finansial Saja', 'Menangani klarifikasi/keringanan syahriah'),
('santri', 'escalations', 'Eskalasi Tiket (FR-08)', 'self_only', 'Buat Tiket Mandiri', 'Mengirim pertanyaan tak terjawab ke pengurus'),

('lurah', 'rbac', 'Manajemen Peran (FR-01)', 'full', 'Supervisi Penuh', 'Kelola akun pengurus, persona uji & matriks RBAC'),
('sekretaris', 'rbac', 'Manajemen Peran (FR-01)', 'none', 'Dilarang', 'Khusus Lurah Pondok'),
('bendahara', 'rbac', 'Manajemen Peran (FR-01)', 'none', 'Dilarang', 'Khusus Lurah Pondok'),
('santri', 'rbac', 'Manajemen Peran (FR-01)', 'none', 'Dilarang', 'Khusus Lurah Pondok');

INSERT INTO `knowledge_documents` (`id`, `doc_code`, `title`, `category`, `audience`, `version`, `file_path`, `file_hash`, `page_count`, `effective_date`, `expiry_date`, `changelog`, `status`, `citation_count`, `uploaded_by`, `approved_by`, `verified_at`) VALUES
(1, 'SOP-TRT-2026-09', 'SOP Perizinan & Ketertiban Santri 2026', 'SOP & Tata Tertib', 'Santri Putra & Putri', '2.1', 'SOP_Perizinan_Ketertiban_2026_v2.1.pdf', '8a4f2c90d112b6a1e39a7d55e12c801b4488c1a2d9f77e2010c3e7d1904b12f1', 24, '2026-11-01', NULL, 'Pembaruan Bab IV Pasal 2 tentang izin pulang mendadak karena keluarga inti sakit & penyesuaian batas jam kunjungan wali santri.', 'active', 18, 2, 1, '2026-11-01 09:15:00'),
(2, 'KDK-ASR-2026-02', 'Kode Etik & Disiplin Asrama Putra', 'Kode Etik Santri', 'Komplek Asrama Putra', '1.4', 'Kode_Etik_Disiplin_Asrama_Putra_v1.4.pdf', '4d91a0bc3e2112a988101c7c220a0d5b8120aa88f9e0e1d44028b12cc7e10221', 16, '2026-07-15', NULL, 'Penyesuaian jam malam santri tahfiz ba\'da sholat Isya berjamaah serta prosedur titipan paket barang wali.', 'active', 12, 2, 1, '2026-07-15 16:00:00'),
(3, 'SOP-SRP-2026-01', 'SOP Peminjaman Sarpras & Fasilitas Aula', 'SOP & Tata Tertib', 'Aula & Laboratorium', '1.0', 'SOP_Peminjaman_Sarpras_Aula_v1.0.pdf', '7f113d99ab2441e09811bc44332a117d89001122aabbccddeeff001122334455', 8, '2027-01-01', NULL, 'Draft awal pengaturan peminjaman aula, proyektor, dan perangkat sound system untuk kegiatan organisasi santri.', 'pending_approval', 0, 2, NULL, NULL),
(4, 'JDW-TKL-2026-11', 'Jadwal Taklim & Pengajian Kitab Kuning Nov 2026', 'Jadwal & Agenda', 'Masjid Utama & Surau', '2.0', 'Jadwal_Taklim_Kitab_Kuning_Nov2026_v2.0.pdf', '9c30aa18ff1223b0449088dd11223344556677889900aabbccddeeff11223344', 6, '2026-11-01', '2026-11-30', 'Kompilasi jadwal pengajian ba\'da Subuh, ba\'da Ashar, dan ba\'da Maghrib untuk bulan November 2026.', 'active', 9, 2, 1, '2026-11-01 07:30:00'),
(5, 'SOP-KSH-2026-05', 'SOP Penanganan Santri Sakit & Rujukan Faskes', 'SOP & Tata Tertib', 'Poskestren & Faskes Luar', '2.0', 'SOP_Santri_Sakit_Rujukan_v2.0.pdf', '1b22cc33dd44ee55ff6677889900aabbccddeeff112233445566778899001122', 12, '2026-10-01', NULL, 'Alur pemeriksaan Poskestren, pemberian obat awal, serta standar komunikasi darurat kepada wali santri.', 'active', 5, 2, 1, '2026-10-01 10:00:00'),
(6, 'SOP-TRT-2025-12', 'SOP Perizinan & Ketertiban Santri 2025 (Arsip Lama)', 'SOP & Tata Tertib', 'Santri Putra & Putri', '1.2', 'SOP_Perizinan_Ketertiban_2025_v1.2.pdf', '00aa11bb22cc33dd44ee55ff6677889900aabbccddeeff112233445566778899', 20, '2025-11-01', '2026-10-31', 'Digantikan otomatis oleh SOP Perizinan & Ketertiban Santri 2026 v2.1.', 'archived', 0, 5, 1, '2025-11-01 08:00:00'),
(7, 'JDW-PKT-2026-11', 'Jadwal Piket Dapur, Kebersihan & Keamanan Nov 2026', 'Jadwal & Agenda', 'Seluruh Asrama Putra & Putri', '2.1', 'Jadwal_Piket_Dapur_Kebersihan_Nov2026_v2.1.pdf', '3344556677889900aabbccddeeff112233445566778899001122334455667788', 10, '2026-11-01', '2026-11-30', 'Pembaruan rotasi kamar piket dapur umum, kebersihan lingkungan Jumat pagi, dan jaga malam keamanan.', 'active', 22, 2, 1, '2026-11-01 08:00:00'),
(8, 'SK-PNG-2026-03', 'SK Pengasuh tentang Tata Cara Pembayaran Syahriah', 'Surat Keputusan Pengasuh', 'Seluruh Wali & Santri', '1.1', 'SK_Tata_Cara_Syahriah_2026_v1.1.pdf', '556677889900aabbccddeeff1122334455667788990011223344556677889900', 5, '2026-08-01', NULL, 'Penegasan batas jatuh tempo syahriah setiap tanggal 10 bulan berikutnya dan kanal resmi pembayaran via Bendahara atau BSI Pondok.', 'active', 7, 2, 1, '2026-08-01 09:00:00');

INSERT INTO `document_sections` (`id`, `document_id`, `chapter_ref`, `section_title`, `keywords`, `content_excerpt`, `full_text`) VALUES
(1, 1, 'Bab IV Pasal 2 Ayat 1', 'Prosedur Izin Khusus & Pulang Mendesak', 'izin pulang mendadak darurat sakit keluarga inti meninggal takziah surat wali', 'Berdasarkan SOP Perizinan Santri Al Barokah, izin pulang darurat karena keluarga inti sakit diperbolehkan dengan mengajukan permohonan tertulis kepada Lurah Pondok dan menunjukkan surat keterangan atau konfirmasi langsung orang tua/wali melalui panggilan telepon resmi ke Sekretariat.', 'Bab IV Pasal 2 Ayat 1: Santri diperkenankan mengajukan izin pulang darurat di luar jadwal liburan apabila terdapat kondisi mendesak pada keluarga inti (orang tua, saudara kandung, atau kakek/nenek) berupa sakit keras yang dirawat atau wafat (takziah). Syarat: (1) Mengisi formulir izin di Sekretariat, (2) Konfirmasi langsung telepon orang tua/wali kepada pengurus piket, dan (3) Pengesahan surat jalan oleh Lurah Pondok (Ust. Mansur).'),
(2, 1, 'Bab II Pasal 1 Ayat 3', 'Batas Jam Kunjungan Wali Santri', 'kunjungan wali jenguk orang tua batas jam akhir pekan minggu sabtu ahad maghrib', 'Wali santri diperkenankan menjenguk putra/putrinya pada hari Sabtu dan Ahad pukul 08:00 hingga maksimal pukul 17:00 WIB (sebelum waktu Maghrib) di area ruang tamu pondok.', 'Bab II Pasal 1 Ayat 3: Kunjungan orang tua/wali santri dilaksanakan pada akhir pekan (Sabtu dan Ahad) mulai pukul 08:00 WIB dan wajib berakhir maksimal pukul 17:00 WIB menjelang adzan Maghrib. Wali santri diharapkan melapor di Pos Keamanan gerbang utama sebelum memasuki area ruang tamu.'),
(3, 2, 'Bab III Pasal 4 Ayat 2', 'Prosedur Titipan Paket Barang & Kiriman Wali', 'titipan paket barang kiriman pos keamanan kurir belanja makanan', 'Seluruh paket barang atau kiriman logistik untuk santri wajib diterima melalui Pos Keamanan Utama untuk pendataan, dan diambil oleh santri bersangkutan ba\'da Ashar (15:30 - 17:00 WIB) dengan menunjukkan kartu santri.', 'Bab III Pasal 4 Ayat 2: Demi ketertiban dan keamanan asrama, kurir dan pengantar paket tidak diperkenankan masuk ke area kamar. Paket dititipkan di Pos Keamanan Gerbang Utama, dicatat di buku ekspedisi piket keamanan, dan hanya boleh diambil oleh santri pemilik pada jam pengambilan ba\'da Ashar pukul 15:30 - 17:00 WIB.'),
(4, 2, 'Bab I Pasal 3 Ayat 1', 'Jam Malam & Ketertiban Istirahat Santri', 'jam malam tidur asrama tahfiz isya ketertiban', 'Santri wajib berada di dalam komplek kamar masing-masing paling lambat pukul 22:00 WIB setelah musyawarah malam selesai, kecuali santri piket keamanan yang bertugas.', 'Bab I Pasal 3 Ayat 1: Seluruh santri wajib menjaga ketenangan asrama mulai pukul 22:00 WIB. Aktivitas belajar mandiri di serambi masjid atau aula di atas pukul 22:00 WIB wajib seizin pengurus kamar.'),
(5, 4, 'Lampiran I Bagian A', 'Jadwal Taklim Rutin Ba\'da Subuh & Ba\'da Maghrib', 'jadwal taklim pengajian kitab kuning subuh maghrib fathul qorib riyadhus shalihin akhlak', 'Taklim Kitab Fathul Qorib dilaksanakan tiap hari ba\'da Subuh (05:00 - 06:15 WIB) di Aula Utama bersama KH. Maimun Z. Sedangkan kajian ba\'da Maghrib (18:15 - 19:15 WIB) bertempat di Masjid Utama sesuai pembagian kitab harian.', 'Lampiran I Bagian A: (1) Taklim Ba\'da Subuh: Kitab Fathul Qorib setiap hari pukul 05:00 - 06:15 WIB di Aula Utama (Pengampu: KH. Maimun Z.). (2) Pengajian Kitab Riyadhus Shalihin tiap Selasa & Kamis pukul 16:00 - 17:15 WIB di Surau Komplek Selatan (Ust. Hanif). (3) Taklim Ba\'da Maghrib: Kajian Akidah & Tafsir Jalalain pukul 18:15 - 19:15 WIB di Masjid Utama.'),
(6, 5, 'Bab II Pasal 1', 'Penanganan Santri Sakit di Poskestren', 'sakit poskestren klinik berobat rujukan faskes periksa', 'Santri yang mengalami keluhan kesehatan wajib melapor ke pengurus kamar untuk didampingi pemeriksaan awal di Poskestren (buka 24 jam jaga piket) sebelum dirujuk ke fasilitas kesehatan luar apabila diperlukan.', 'Bab II Pasal 1: Santri sakit tidak diperkenankan keluar pondok sendiri tanpa pendampingan pengurus kesehatan/piket. Pemeriksaan awal dilakukan di Poskestren, dan apabila memerlukan rujukan ke klinik/RS, pengurus menghubungi orang tua/wali santri terlebih dahulu.'),
(7, 7, 'Pasal 4 Ayat 1', 'Jadwal Piket Dapur & Kebersihan Asrama', 'piket dapur kebersihan selokan jumat hari ini kamar umar ali utsman abu bakar', 'Piket Dapur Umum & Konsumsi Putra bertugas pagi (05:30 WIB) dan sore (16:30 WIB) oleh Kamar Ali 01 & 02. Sedangkan Piket Kebersihan Lingkungan & Sanitasi dilaksanakan Jumat pagi (06:00 - 07:30 WIB) oleh Kamar Umar 04 & Utsman 03.', 'Pasal 4 Ayat 1: Pembagian piket harian & mingguan: (a) Piket Dapur Putra: Kamar Ali bin Abi Thalib 01 & 02 setiap pukul 05:30 & 16:30 WIB. (b) Piket Kebersihan Lingkungan & Sanitasi: Kamar Umar 04 & Utsman 03 setiap Jumat pagi pukul 06:00 - 07:30 WIB di Halaman Tengah & Posko.'),
(8, 8, 'Pasal 2 Ayat 1', 'Ketentuan Pembayaran Syahriah Bulanan', 'syahriah bayar spp bulanan tagihan bendahara bsi jatuh tempo rekening', 'Pembayaran syahriah bulanan santri Al Barokah jatuh tempo setiap tanggal 10 bulan berikutnya. Pembayaran hanya dilayani langsung di Kantor Bendahara (Ust. Hanif) secara tunai atau transfer ke rekening resmi BSI Pondok Pesantren Al Barokah dengan konfirmasi bukti transfer.', 'Pasal 2 Ayat 1: Kewajiban syahriah dibayarkan paling lambat tanggal 10 bulan berjalan/berikutnya. Untuk menjaga amanah pencatatan, santri atau wali santri yang melakukan transfer via BSI wajib menyerahkan atau menunjukkan bukti transfer kepada Bendahara Pondok (Ust. Hanif).');

INSERT INTO `schedule_entries` (`id`, `schedule_code`, `title`, `subtitle`, `division`, `target_audience`, `frequency`, `time_range`, `location`, `pic_name`, `kamar_assigned`, `source_document_id`, `sync_status`, `citation_count`, `created_by`) VALUES
(1, 'JDW-TKL-2026-11', 'Taklim Ba\'da Subuh: Kitab Fathul Qorib', 'Kajian Fiqih Ibadah Dasar • Rutin Subuh', 'taklim', 'Santri Putra & Putri', 'Tiap Hari', '05:00 - 06:15 WIB', 'Aula Utama Pondok', 'KH. Maimun Z. (Pendamping: Ust. Mansur)', 'Semua Kamar', 4, 'indexed', 14, 2),
(2, 'JDW-PKT-2026-11', 'Piket Dapur & Konsumsi Harian', 'Persiapan makan santri & logistik beras', 'dapur', 'Santri Putra', 'Setiap Pagi & Sore', '05:30 & 16:30 WIB', 'Komplek Dapur Putra', 'Koordinator Dapur Putra', 'Kamar Ali 01 & Kamar 02', 7, 'indexed', 22, 2),
(3, 'JDW-TKL-2026-11', 'Pengajian Kitab Riyadhus Shalihin', 'Kajian Hadits & Tazkiyatun Nafs', 'taklim', 'Santri Putra', 'Selasa & Kamis', '16:00 - 17:15 WIB', 'Surau Komplek Selatan', 'Ust. Hanif (Badal: Ust. Fauzi)', 'Santri Putra', 4, 'indexed', 9, 2),
(4, 'JDW-KBS-2026-11', 'Piket Kebersihan Lingkungan & Sanitasi', 'Kerja bakti asrama, selokan, dan halaman', 'kebersihan', 'Santri Putra', 'Jumat Pagi', '06:00 - 07:30 WIB', 'Halaman Tengah & Posko', 'Koordinator: Santri Fauzan', 'Kamar Umar 04 & Utsman 03', 7, 'indexed', 11, 2),
(5, 'JDW-REV-DPR-08', 'Piket Dapur Putri Ba\'da Maghrib', 'Pengajuan pergantian shift dari Ustadzah Pengasuh', 'dapur', 'Santri Putri', 'Harian Ba\'da Maghrib', '18:30 - 19:30 WIB', 'Dapur Komplek Putri', 'Ustzh. Maryam (Pengasuh)', 'Kamar Aisyah 03', 7, 'review', 0, 4),
(6, 'JDW-TKL-2026-11', 'Taklim Mingguan: Akhlak Lil Banat', 'Adab Pergaulan & Birrul Walidain Khusus Putri', 'taklim', 'Santri Putri', 'Ahad Pagi', '08:30 - 10:30 WIB', 'Gedung Khadijah Lt. 2', 'Ustzh. Nurul', 'Santri Putri', 4, 'indexed', 8, 2),
(7, 'JDW-KMN-2026-11', 'Ronda & Jaga Pos Keamanan Gerbang Utama', 'Pengawasan tamu, gerbang malam & titipan paket', 'keamanan', 'Santri Putra', 'Tiap Malam (Bergilir)', '21:00 - 04:30 WIB', 'Pos Keamanan Gerbang Utama', 'Seksi Keamanan Pondok', 'Kamar Abu Bakar 02', 7, 'indexed', 6, 2);

INSERT INTO `billing_records` (`id`, `student_user_id`, `billing_type`, `period`, `amount`, `due_date`, `payment_status`, `payment_method`, `notes`, `verified_by`, `verified_at`) VALUES
(1, 6, 'Syahriah Bulanan', 'November 2026', 350000.00, '2026-12-10', 'Belum Bayar', NULL, 'Menunggu konfirmasi pembayaran tunai/BSI', NULL, NULL),
(2, 7, 'Syahriah Bulanan', 'November 2026', 350000.00, '2026-12-10', 'Menunggak', NULL, 'Tunggakan melewati batas toleransi awal', NULL, NULL),
(3, 8, 'Syahriah Bulanan', 'November 2026', 350000.00, '2026-12-10', 'Lunas', 'Transfer BSI', 'Terverifikasi via mutasi rekening BSI Pondok', 3, '2026-12-01 09:42:00'),
(4, 9, 'Syahriah + Kitab', 'November 2026', 425000.00, '2026-12-10', 'Belum Bayar', NULL, 'Termasuk iuran kitab taklim semester ganjil', NULL, NULL),
(5, 10, 'Syahriah Bulanan', 'November 2026', NULL, NULL, 'Data Tidak Lengkap', NULL, 'Edge Case FR-06: Nominal dan jatuh tempo belum diinput', NULL, NULL),
(6, 11, 'Syahriah Bulanan', 'November 2026', 350000.00, '2026-12-10', 'Lunas', 'Tunai Kantor Bendahara', 'Diserahkan langsung ke Ust. Hanif', 3, '2026-11-28 14:10:00');

INSERT INTO `reminder_simulations` (`id`, `billing_id`, `recipient_user_id`, `period`, `message_content`, `approval_status`, `simulation_status`, `approved_by`, `sent_at`) VALUES
(1, 1, 6, 'November 2026', 'Assalamu\'alaikum Akhi Ahmad Fauzi. Tagihan syahriah bulan November 2026 sebesar Rp 350.000 tercatat belum terkonfirmasi lunas di pembukuan. Pembayaran dapat diserahkan langsung ke Kantor Bendahara (Ust. Hanif) atau melalui rekening resmi BSI Pesantren Al Barokah.', 'approved', 'simulated_sent', 3, '2026-12-01 08:00:00'),
(2, 2, 7, 'November 2026', 'Assalamu\'alaikum Akhi Fikri Ramadhan. Mohon tabayyun terkait kewajiban syahriah November 2026 sebesar Rp 350.000 (jatuh tempo 10 Des 2026). Apabila ada kendala, silakan hubungi Ust. Hanif di Kantor Bendahara.', 'approved', 'simulated_sent', 3, '2026-11-30 16:15:00');

INSERT INTO `chat_conversations` (`id`, `user_id`, `sender_type`, `message`, `topic`, `matched_document_id`, `matched_section_id`, `confidence_score`, `answer_status`, `feedback`, `created_at`) VALUES
(1, 6, 'santri', 'Bagaimana ketentuan perizinan santri jika ingin pulang mendadak karena keluarga sakit?', 'perizinan', 1, 1, 98, 'verified', 'helpful', '2026-12-02 08:14:00'),
(2, 6, 'aika', 'Berdasarkan SOP Perizinan Santri Al Barokah, izin pulang darurat karena keluarga inti sakit diperbolehkan dengan mengajukan permohonan tertulis kepada Lurah Pondok dan menunjukkan surat keterangan atau konfirmasi langsung orang tua/wali melalui panggilan telepon resmi ke Sekretariat.', 'perizinan', 1, 1, 98, 'verified', 'helpful', '2026-12-02 08:15:00'),
(3, 7, 'santri', 'Apakah santri boleh menyewa sound system aula pondok untuk kegiatan angkatan hari Ahad malam? Berapa infaq pemakaiannya?', 'sarpras', NULL, NULL, 0, 'escalated', 'none', '2026-12-02 08:18:00'),
(4, 7, 'aika', 'Afwan Akhi, ketentuan mengenai penyewaan atau peminjaman inventaris sound system aula pondok untuk acara mandiri santri belum tercantum dalam dokumen SOP resmi yang aktif saat ini.', 'sarpras', NULL, NULL, 0, 'escalated', 'none', '2026-12-02 08:19:00'),
(5, 8, 'santri', 'Jadwal piket dapur umum hari Jumat sore giliran kamar mana ustadz?', 'jadwal', 7, 7, 95, 'verified', 'helpful', '2026-12-02 07:40:00'),
(6, 9, 'santri', 'Batas jam kunjungan wali santri di akhir pekan sampai jam berapa?', 'kunjungan', 1, 2, 96, 'verified', 'helpful', '2026-12-01 16:12:00'),
(7, 11, 'santri', 'Pengajuan keringanan syahriah bulanan karena musibah keluarga di kampung.', 'syahriah', NULL, NULL, 0, 'financial_private', 'none', '2026-12-01 19:40:00');

INSERT INTO `escalation_tickets` (`id`, `ticket_code`, `student_user_id`, `conversation_id`, `category`, `assigned_role`, `priority`, `question_text`, `ai_detection_note`, `status`, `official_reply`, `sync_to_sop_draft`, `created_at`) VALUES
(1, '#AIKA-ESK-2401', 7, 3, 'sarpras', 'lurah', 'urgent', 'Apakah boleh sewa sound system aula pondok untuk kegiatan angkatan hari Ahad malam? Berapa infaq pemakaiannya?', 'Pertanyaan tidak tercantum di SOP Sarpras 2026. Dihentikan otomatis dari dugaan/halusinasi demi tabayyun.', 'open', NULL, 1, '2026-12-02 08:19:00'),
(2, '#AIKA-ESK-2402', 9, NULL, 'perizinan', 'lurah', 'urgent', 'Pengajuan dispensasi kepulangan untuk takziah kakek kandung di luar jadwal libur semester. Berkas wafat sudah diunggah.', 'Korelatif: SOP Perizinan Bab IV Pasal 2 (Dispensasi Kematian Keluarga Inti). Syarat surat jalan Lurah.', 'in_review', NULL, 0, '2026-12-02 07:45:00'),
(3, '#AIKA-ESK-2403', 6, NULL, 'piket', 'sekretaris', 'normal', 'Permohonan klarifikasi penyesuaian jadwal piket kebersihan dapur karena berbarengan jadwal tasmi\' juz 30 Ahad pagi.', 'Diteruskan ke Sekretariat Piket (Ust. Zaid) untuk pengecekan rotasi kamar.', 'open', NULL, 0, '2026-12-01 21:10:00'),
(4, '#AIKA-ESK-2404', 11, 7, 'finansial', 'bendahara', 'normal', 'Permohonan keringanan / penjadwalan ulang syahriah November 2026 dikarenakan orang tua sedang tertimpa musibah di kampung.', 'Privat Finansial: Isi permohonan disembunyikan dari Lurah & Sekretariat sesuai adab privasi.', 'open', NULL, 0, '2026-12-01 19:40:00');

INSERT INTO `audit_logs` (`actor_user_id`, `action`, `object_type`, `object_id`, `severity`, `description`, `ip_address`, `created_at`) VALUES
(2, '403_BLOCKED', 'route', '/billing', 'critical', 'Akun Ust. Zaid (Sekretariat) mencoba membuka /billing (Syahriah & Tagihan). Akses ditolak secara otomatis oleh gatekeeper RBAC.', '127.0.0.1', '2026-12-02 08:24:00'),
(1, 'LOGIN_SSO', 'session', 'lurah', 'success', 'Ust. Mansur mengautentikasi sesi Meja Lurah dari lingkungan simulasi internal.', '127.0.0.1', '2026-12-02 08:15:00'),
(3, 'VERIFY_PAYMENT', 'billing', '3', 'success', 'Ust. Hanif memverifikasi pelunasan Zaid Abdullah (NIS 24089) via Transfer BSI.', '127.0.0.1', '2026-12-02 09:42:00'),
(3, 'SIMULATE_REMINDER', 'reminder', '2', 'info', 'Ust. Hanif menyetujui simulasi pengingat Fikri Ramadhan (NIS 24045).', '127.0.0.1', '2026-12-01 16:15:00'),
(2, 'SUBMIT_SOP_DRAFT', 'document', '3', 'warning', 'Ust. Zaid mengajukan draf SOP Peminjaman Sarpras & Fasilitas Aula v1.0 kepada Ust. Mansur untuk pengesahan.', '127.0.0.1', '2026-11-28 14:20:00'),
(1, 'APPROVE_DOCUMENT', 'document', '1', 'success', 'Ust. Mansur menyetujui aktivasi SOP Perizinan & Ketertiban Santri 2026 v2.1. Versi v1.2 otomatis diarsipkan.', '127.0.0.1', '2026-11-01 09:15:00');
