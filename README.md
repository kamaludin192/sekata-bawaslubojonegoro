# SEKATA — Rumah & Sistem Koordinasi Tata Kelola Kelembagaan
**Bawaslu Kabupaten Bojonegoro (v5.0-KONTROL • UI Sidebar & Multi-Tab Utama)**

## Arsitektur & Fitur Utama
1. **Empat Dimensi Pengendalian Kelembagaan (Tanpa Sekat Divisi):**
   - **Program Kerja (`program_kerja` & `backend/api/program.php`):** Pemantauan sasaran strategis, penanggung jawab pimpinan, target output, dan persentase capaian program.
   - **RENJA & Jadwal (`renja_kegiatan` & `backend/api/renja.php`):** Pengelolaan rencana kerja yang terhubung ke Program Kerja, kelompok anggaran (*Operasional / Non-Operasional*), kontrol jadwal (terjadwal vs belum bertanggal), impor/ekspor XLSX, serta cetak laporan resmi berkop & QR-Code ([verifikasi.html](verifikasi.html)).
   - **Keputusan Pleno (`notulen_lembar_pleno` & `keputusan_pleno`):** Alur berjenjang **Catatan Notulen** (*mencatat usulan dari siapa*) → **Lembar Pleno Terpadu** (*pratinjau & unduh `.DOC`*) → **Keputusan Pleno & Instruksi Pimpinan** (*penugasan pelaksana, unggah bukti PDF/JPG/PNG, dan generator Berita Acara `.DOC`*).
   - **Tertib Anggaran (`revisi_pagu_logs`):** Kurva-S (RPD vs Aktual), distribusi status kegiatan, kontrol tahapan pencairan (`SPJ → BPP → SPM → SP2D`), peringatan dini `POTENSI GESER`, riwayat revisi POK, dan Backup/Restore `.JSON`.
2. **Penyederhanaan 3 Peran Sistem (`Master`, `Admin`, `User`):**
   - **Master (Pimpinan):** Kontrol penuh seluruh dimensi, peninjauan Lembar Pleno, pengesahan Keputusan Pleno, dan Mode Paparan.
   - **Admin (1 Administrator Tunggal & Notulen):** Pengelolaan Program, RENJA, Tertib Anggaran, pencatatan notulen ke Lembar Pleno, serta manajemen akun (**dibatasi maksimal 1 akun `Admin` aktif**).
   - **User (Staf Pelaksana):** Pemantauan dashboard dan pelaporan tindak lanjut Keputusan Pleno / Instruksi Pimpinan.
3. **Antarmuka Utama & Aksesibilitas:**
   - Mempertahankan desain sidebar + topbar utama (`IBM Plex Sans` & `IBM Plex Mono`, *Dark Mode*, *Mode Paparan Pleno*, tirai pembuka pra-login + pemantauan offline di `login.html` & `index.html`), dilengkapi atribut `role="dialog"`, `aria-modal="true"`, manajemen fokus modal, dan asosiasi label eksplisit pada setiap input formulir.
