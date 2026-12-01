CREATE DATABASE IF NOT EXISTS sekata_bawaslu_bojonegoro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sekata_bawaslu_bojonegoro;

-- ============================================================================
-- SEKATA v5.0 — Rumah & Sistem Koordinasi Tata Kelola Kelembagaan
-- Bawaslu Kabupaten Bojonegoro
-- Peran Sistem: Master (Pimpinan), Admin (1 Administrator/Notulen), User (Staf)
-- 4 Dimensi Utama: Program, RENJA, Keputusan Pleno, Tertib Anggaran
-- ============================================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(30) NULL,
    nama_lengkap VARCHAR(120) NOT NULL,
    jabatan VARCHAR(120) NOT NULL DEFAULT 'Staf Pelaksana',
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Master', 'Admin', 'User') NOT NULL DEFAULT 'User',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login DATETIME NULL
);

-- Catatan seed: ganti password_hash via PASSWORD_BCRYPT sebelum deploy produksi (simulasi UI memakai mode simulasi lokal).
INSERT INTO users (nip, nama_lengkap, jabatan, email, password_hash, role, is_active) VALUES
('198204102010011001', 'Ketua Bawaslu Bojonegoro', 'Ketua / Pimpinan Bawaslu Kabupaten Bojonegoro', 'master@bojonegoro.bawaslu.go.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Master', 1),
('198805122015031002', 'Administrator & Notulen Sekretariat', 'Administrator Tunggal & Notulen Pleno', 'admin@bojonegoro.bawaslu.go.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 1),
('199207142019031008', 'Ahmad Fauzi, S.H.', 'Staf Pelaksana Pengawasan', 'fauzi@bojonegoro.bawaslu.go.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'User', 1),
('199411032020122011', 'Siti Rahmawati, S.E.', 'Staf Pelaksana Keuangan & Administrasi', 'siti.rahmawati@bojonegoro.bawaslu.go.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'User', 1);

-- DIMENSI 1: PROGRAM KERJA KELEMBAGAAN
CREATE TABLE program_kerja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_anggaran YEAR NOT NULL DEFAULT 2026,
    kode_program VARCHAR(30) NOT NULL UNIQUE,
    nama_program VARCHAR(255) NOT NULL,
    penanggung_jawab VARCHAR(120) NOT NULL DEFAULT 'Pimpinan Bawaslu',
    target_output VARCHAR(255) NOT NULL,
    capaian_persen TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status_program ENUM('PERENCANAAN', 'BERJALAN', 'TERCAPAI', 'PERLU ATENSI') NOT NULL DEFAULT 'BERJALAN',
    keterangan TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- DIMENSI 2 & 4: RENJA & TERTIB ANGGARAN
CREATE TABLE renja_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_anggaran YEAR NOT NULL DEFAULT 2026,
    program_id INT NULL,
    kode_kegiatan VARCHAR(30) NOT NULL UNIQUE,
    nama_kegiatan VARCHAR(255) NOT NULL,
    kelompok_anggaran ENUM('Operasional', 'Non-Operasional') NOT NULL DEFAULT 'Non-Operasional',
    tipe_kegiatan VARCHAR(100) NOT NULL DEFAULT 'Rapat Biasa',
    tanggal_kegiatan DATE NULL,
    pagu_semula DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    pagu DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    serapan DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tahap_pencairan ENUM('Belum Diajukan', 'Pengajuan SPJ', 'Verifikasi BPP', 'Terbit SPM', 'Cair SP2D') NOT NULL DEFAULT 'Belum Diajukan',
    status_kegiatan ENUM('BERJALAN', 'TERLAKSANA DAN TERSERAP', 'TERLAKSANA BELUM TERSERAP', 'BELUM TERLAKSANA', 'POTENSI GESER') NOT NULL DEFAULT 'BELUM TERLAKSANA',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES program_kerja(id) ON DELETE SET NULL
);

CREATE TABLE revisi_pagu_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    renja_id INT NOT NULL,
    nomor_revisi VARCHAR(80) NOT NULL,
    pagu_sebelum DECIMAL(15,2) NOT NULL,
    pagu_sesudah DECIMAL(15,2) NOT NULL,
    keterangan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (renja_id) REFERENCES renja_kegiatan(id) ON DELETE CASCADE
);

-- DIMENSI 3 (TAHAP 1 & 2): CATATAN NOTULEN -> LEMBAR PLENO TERPADU
CREATE TABLE notulen_lembar_pleno (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_anggaran YEAR NOT NULL DEFAULT 2026,
    kode_butir VARCHAR(30) NOT NULL UNIQUE,
    nomor_lembar VARCHAR(80) NOT NULL DEFAULT 'Lembar Pleno #01/2026',
    tanggal_catat DATE NOT NULL,
    pengusul_nama VARCHAR(120) NOT NULL,
    jabatan_pengusul VARCHAR(120) NOT NULL DEFAULT 'Pimpinan / Sekretariat',
    pokok_bahasan VARCHAR(255) NOT NULL,
    catatan_notulen TEXT NOT NULL,
    status_lembar ENUM('DICATAT NOTULEN', 'TERHIMPUN LEMBAR PLENO', 'MASUK PLENO') NOT NULL DEFAULT 'DICATAT NOTULEN',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- DIMENSI 3 (TAHAP 3): KEPUTUSAN PLENO & INSTRUKSI PIMPINAN
CREATE TABLE keputusan_pleno (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pleno VARCHAR(30) NOT NULL UNIQUE,
    tahun_anggaran YEAR NOT NULL DEFAULT 2026,
    notulen_id INT NULL,
    asal_usulan VARCHAR(160) NULL,
    nomor_sidang VARCHAR(80) NOT NULL DEFAULT 'Pleno Rutin #42/2026',
    tanggal_rapat DATE NOT NULL,
    isi_keputusan TEXT NOT NULL,
    pelaksana_id INT NOT NULL,
    tenggat_waktu DATE NOT NULL,
    status_tindak_lanjut ENUM('BELUM SELESAI', 'PROSES', 'SELESAI') NOT NULL DEFAULT 'BELUM SELESAI',
    lampiran_bukti VARCHAR(255) NULL,
    catatan_penyelesaian TEXT NULL,
    FOREIGN KEY (notulen_id) REFERENCES notulen_lembar_pleno(id) ON DELETE SET NULL,
    FOREIGN KEY (pelaksana_id) REFERENCES users(id)
);
