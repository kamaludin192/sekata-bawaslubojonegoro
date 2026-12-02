# Product Requirements Document (PRD) — Transformasi Produksi Aplikasi SEKATA Bawaslu Kabupaten Bojonegoro

**Versi Dokumen:** 1.0  
**Tanggal:** 1 Desember 2026  
**Instansi Pemilik:** Badan Pengawas Pemilihan Umum (Bawaslu) Kabupaten Bojonegoro  
**Nama Sistem:** SEKATA — Rumah & Sistem Koordinasi Tata Kelola Kelembagaan  
**Basis Arsitektur:** Laravel (PHP ≥ 8.2) + Inertia.js (CSR) + Vue 3 + TypeScript + shadcn-vue + Hybrid REST API (`/api/v1/*`) + SQLite  
**Target Infrastruktur Awal:** Shared Hosting (Fase Sementara, Siap Migrasi ke VPS + Cloudflare Zero Trust)  
**Salinan Google Docs:** [Business Requirements Document (BRD) — SEKATA](https://docs.google.com/document/d/1TE_DSvvpHcCrEPMzpqZFDaLmT42FDdS1u32OXUkT82A/edit)  
**Dokumen Terkait:** [Aturan Agen (`AGENTS.md`)](../AGENTS.md) · [Papan Eksekusi (`SPEC.md`)](SPEC.md) · [Arsitektur Sistem & DB (`ARCHITECTURE.md`)](ARCHITECTURE.md) · [Kontrak API (`API_SPEC.md`)](API_SPEC.md) · [Sistem Desain UI (`DESIGN.md`)](DESIGN.md)

---

## 1. Ringkasan Eksekutif & Latar Belakang Bisnis

Aplikasi SEKATA saat ini masih berjalan sebagai prototipe berbasis berkas statis (`index.html`, `login.html`, `verifikasi.html`, `assets/js/app.js`) dan skrip PHP native (`backend/api/*.php`) yang belum memenuhi standar keamanan, keandalan data, maupun kolaborasi lintas perangkat di lingkungan pemerintahan. Seluruh data operasional 4 Dimensi saat ini tersimpan pada browser lokal (`localStorage`), sehingga data yang dicatat oleh pimpinan atau staf di kantor tidak tersinkron ke perangkat lain ketika diakses dari luar kantor. Di sisi keamanan, halaman utama belum dijaga otentikasi sisi server, endpoint pembacaan data belum terkunci otorisasi, fitur simulasi login lokal masih tersedia, berkas bukti tindak lanjut pleno diletakkan pada direktori publik (`uploads/bukti_pleno/`), grafik Kurva-S masih menggunakan persentase statis, dan halaman verifikasi QR hanya membaca parameter URL di sisi klien tanpa validasi database.

Untuk membawa SEKATA ke tingkat standar industri serta mempublikasikannya agar dapat diakses oleh personel internal Bawaslu Kabupaten Bojonegoro dari mana saja dan melalui perangkat apa saja, dibutuhkan pembangunan ulang aplikasi menggunakan arsitektur modern yang menyatukan ketahanan backend Laravel berpola **SOLID**, antarmuka komponen aksesibel Vue 3 + TypeScript dengan `shadcn-vue`, dan basis data SQLite terisolasi. Desain ini tetap mempertahankan identitas tata letak 8 tab antarmuka v4 yang sudah dikenal pengguna internal, sekaligus siap dijalankan di Shared Hosting terlebih dahulu sebelum dipindahkan ke VPS dengan pagar jaringan Cloudflare Zero Trust pada tahap infrastruktur lanjutan.

### Kesenjangan Sistem Lama dan Solusi Produksi

| Area Bisnis | Kondisi Prototipe Saat Ini | Solusi Target Produksi (PRD) |
| :--- | :--- | :--- |
| Penyimpanan Data 4 Dimensi | Tersimpan di `localStorage` browser (`sekata_v5_*`), terisolasi per perangkat. | Tersentralisasi di SQLite privat (`storage/app/private/database/sekata.sqlite`) sehingga seluruh perangkat langsung sinkron. |
| Otentikasi & Akses Internal | Mode simulasi offline aktif di login, tanpa 2FA, cookie sesi belum mengaktifkan atribut keamanan penuh. | Akun tertutup oleh `Master`/`Admin`, sandi sementara acak tampil-sekali, wajib rotasi sandi awal, wajib 2FA TOTP + Recovery Codes. |
| Penyimpanan Lampiran Bukti | Diunggah ke folder publik `uploads/bukti_pleno/` di bawah webroot. | Disimpan di disk privat server (`storage/app/private/bukti_pleno/`) dan hanya dialirkan oleh controller berotorisasi. |
| Grafik Kurva-S Anggaran | Menggunakan array persentase bulanan statis di JavaScript klien. | Dihitung otomatis oleh server (`CalculateKurvaSAction`) dari tabel `rpd_targets` dan riwayat pencairan aktual `realisasi_logs`. |
| Keabsahan QR Laporan | `verifikasi.html` hanya memvalidasi format angka dari URL klien (rentan manipulasi). | Terhubung langsung ke catatan kriptografis server `report_verifications`, disertai fitur pencabutan token. |
| Aset Frontend & CDN | Memuat Tailwind CDN, Chart.js, SheetJS, Lucide, QRCode, dan Google Fonts via jaringan luar saat runtime. | Seluruh aset dan font dibundel lokal via Vite ke `public/build/` tanpa CDN runtime dan tanpa daemon Node.js di server. |

---

## 2. Sasaran Bisnis, Ruang Lingkup, & Batasan

### 2.1 Sasaran Bisnis Utama

- **Sentralisasi & Sinkronisasi Real-Time:** Seluruh pengelolaan Program Kerja, RENJA, Tertib Anggaran, Catatan Notulen, Lembar Pleno, dan Keputusan Pleno tersinkron 100% di database server agar pimpinan dan staf dapat bekerja dari kantor maupun luar kota menggunakan desktop, tablet, atau ponsel.
- **Kontrol Akses Internal Ketat (Pendekatan B):** Menjamin hanya personel internal yang terdaftar yang dapat masuk ke sistem melalui kebijakan tanpa pendaftaran publik, kunci akun otomatis setelah gagal login berulang, rotasi kata sandi wajib, serta autentikasi dua langkah berbasis Authenticator App (TOTP).
- **Kepatuhan Audit Keuangan & Tata Kelola:** Melindungi integritas pagu anggaran melalui penguncian perubahan pagu khusus lewat alur Revisi POK, pencatatan tanggal setiap realisasi serapan, penghapusan aman berbasis `SoftDeletes`, serta rekaman aktivitas *append-only* pada `audit_logs`.
- **Verifikasi Dokumen Eksternal Terbatas:** Memungkinkan auditor maupun pihak pemeriksa memindai kode QR pada laporan cetak maupun dokumen Word (`.DOC`) untuk memastikan keaslian dokumen ke server tanpa membocorkan data operasional internal atau lampiran bukti.
- **Pelestarian Identitas Antarmuka v4:** Mempertahankan struktur 8 menu samping, topbar, tema warna marun/slate, tipografi `IBM Plex Sans` dan `IBM Plex Mono`, *Dark Mode*, serta *Mode Paparan Pleno* agar personel tidak mengalami disorientasi saat beralih ke sistem baru.

### 2.2 Di Luar Ruang Lingkup (*Out-of-Scope*)

- Penerapan pagar perimeter jaringan tingkat server seperti Cloudflare Access, Cloudflare Tunnel, Tailscale, WireGuard, atau pembatasan IP kantor — ditangguhkan sampai fase pemindahan ke VPS.
- Integrasi layanan pengiriman email/SMTP, SMS, atau WhatsApp Gateway untuk pengiriman OTP maupun reset kata sandi; seluruh pemulihan keamanan memakai mekanisme administratif internal dan TOTP lokal.
- Pengaktifan Inertia Server-Side Rendering (SSR) berbasis daemon Node.js di Shared Hosting; aplikasi beroperasi menggunakan Inertia Client-Side Rendering (CSR) dengan bundle statis Vite.
- Migrasi data otomatis dari database MySQL lama, folder `uploads/` lama, maupun ekspor JSON prototipe `localStorage`; peluncuran sistem dimulai dari kondisi database baru yang bersih (*greenfield*).
- Dukungan multi-instansi atau multi-kabupaten (*multi-tenancy*).

---

## 3. Pemangku Kepentingan & Matriks Hak Akses

Aplikasi menyederhanakan struktur peran organisasi menjadi 3 peran internal tanpa sekat divisi, ditambah 1 peran akses publik terbatas untuk pemindaian QR.

| Peran | Deskripsi Organisasi | Ringkasan Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Master** | Pimpinan Bawaslu Kabupaten Bojonegoro | Pemegang kendali penuh seluruh 4 Dimensi; satu-satunya pihak yang berwenang mengesahkan Lembar Pleno menjadi Keputusan Pleno, mengelola/mengedit/membuka kembali (`reopen`) instruksi Pleno, mencabut token QR, melihat audit log penuh, mengelola akun `Admin` dan sesama `Master`, serta menjalankan Restore paket `.ZIP`. |
| **Admin** | Administrator Tunggal & Notulen Sekretariat (dibatasi maksimal 1 akun aktif) | Mengelola Program Kerja, RENJA, jadwal, Target RPD, Revisi POK, Realisasi, Impor/Ekspor Excel, serta Notulen hingga tahap Lembar Pleno; mengelola akun `User`; menerbitkan QR laporan dan mengekspor Backup `.ZIP`; namun dilarang menyentuh akun `Master`, membuat `Admin` kedua, atau mengesahkan/mengedit Keputusan Pleno. |
| **User** | Staf Pelaksana Internal | Memantau ringkasan dashboard dan seluruh 4 Dimensi secara internal, melaporkan progres tindak lanjut serta mengunggah berkas bukti khusus pada Keputusan Pleno yang ditugaskan kepadanya, dan dilarang menerbitkan token QR resmi. |
| **Auditor / Pemeriksa Eksternal** | Pihak eksternal pemindai QR laporan | Tidak memiliki akun login. Hanya dapat mengakses halaman verifikasi publik `/verifikasi` dengan token QR yang sah untuk melihat status keabsahan dan metadata ringkasan non-sensitif. |

### Matriks Wewenang Fungsional per Peran

| Fitur / Aksi Bisnis | Master | Admin | User |
| :--- | :---: | :---: | :---: |
| Membaca Dashboard, Program Kerja, RENJA, Jadwal, Notulen, & Pleno | Ya | Ya | Ya |
| Tambah & Edit Program Kerja (`program_kerja`) | Ya | Ya | Tidak |
| Arsip / Hapus Aman Program Kerja (`SoftDeletes`) | Ya | Ya | Tidak |
| Tambah & Edit Rincian RENJA (`pagu` terkunci wajib lewat Revisi POK) | Ya | Ya | Tidak |
| Impor/Ekspor `.XLSX`, Input Realisasi + Tanggal, Target RPD, & Revisi POK | Ya | Ya | Tidak |
| Tambah & Edit Tahun Anggaran (termasuk mengedit TA berstatus `ARSIP`) | Ya | Ya | Tidak |
| Catat & Edit Notulen hingga status `TERHIMPUN LEMBAR PLENO` | Ya | Ya | Tidak |
| Sahkan Lembar Pleno ke Keputusan Pleno & Edit/Arsip Instruksi Pleno | Ya | Tidak | Tidak |
| Buka Kembali Status Pleno (`reopen` dari `SELESAI` ke `PROSES`) | Ya | Tidak | Tidak |
| Lapor Tindak Lanjut & Unggah `lampiran_bukti` (status selain `SELESAI`) | Semua butir | Jika ditugaskan (`pelaksana_id`) | Jika ditugaskan (`pelaksana_id`) |
| Unduh / Pratinjau Berkas `lampiran_bukti` Privat | Semua butir | Semua butir | Khusus tugas milik sendiri |
| Terbitkan Token QR Laporan & Lihat Riwayat Verifikasi QR | Ya | Ya | Tidak |
| Cabut (*Revoke*) Token Verifikasi QR | Ya | Tidak | Tidak |
| Kelola Akun `User` & Reset Sandi/2FA `User` | Ya | Ya | Tidak |
| Kelola Akun `Admin` (maks. 1 aktif) & `Master` | Ya | Dilarang | Tidak |
| Lihat Rekaman `audit_logs` | Penuh | Operasional | Tidak |
| Ekspor Backup Paket Lengkap (`.ZIP`) | Ya | Ya | Tidak |
| Eksekusi Restore Paket Lengkap (`.ZIP`) | Ya | Tidak | Tidak |

---

## 4. Kebutuhan Fungsional Sistem (*Functional Requirements*)

### FR-01: Otentikasi Tertutup, Sandi Sementara, & Wajib 2FA TOTP

1. **Tanpa Registrasi Publik:** Halaman pendaftaran mandiri dan pemulihan sandi berbasis email publik dinonaktifkan sepenuhnya. Akun hanya dibuat oleh `Master` atau `Admin` sesuai batas wewenang.
2. **Sandi Sementara Acak Tampil-Sekali (*One-Time Reveal*):** Saat akun dibuat atau mengalami reset keamanan (`reset-security`), server menghasilkan kata sandi acak kriptografis 16 karakter, menyimpannya dalam bentuk hash (`Bcrypt`/`Argon2id`), mengaktifkan flag wajib ganti sandi (`must_change_password`), menghapus secret 2FA serta lockout sebelumnya, mencabut seluruh sesi aktif target, dan menampilkan sandi sementara hanya satu kali pada modal pembuat akun untuk diserahkan secara internal.
3. **Gerbang Masuk Bertahap:** Pengguna yang lolos verifikasi email dan kata sandi wajib melewati dua middleware berurutan sebelum memasuki dashboard atau memanggil API:
   - **Tahap 1 — Wajib Ganti Sandi Awal (`/password/change`):** Memaksa pengguna mengganti sandi sementara dengan sandi baru minimal 12 karakter (kombinasi huruf besar, huruf kecil, angka, dan simbol) yang berbeda dari sandi sebelumnya.
   - **Tahap 2 — Aktivasi / Tantangan 2FA TOTP (`/2fa/setup` & `/2fa/challenge`):** Akun baru diarahkan ke halaman setup yang menampilkan QR Code SVG yang dirender secara lokal di server (`BaconQrRenderer` / `bacon/bacon-qr-code`) serta kode Base32 manual, meminta konfirmasi kode 6 digit pertama, lalu mengeluarkan 8 Recovery Codes sekali pakai. Pada setiap sesi login berikutnya, pengguna wajib memasukkan kode 6 digit TOTP (toleransi ±30 detik dengan proteksi anti-pemakaian ulang `last_totp_step`) atau 1 Recovery Code.
4. **Proteksi Sesi & Pemulihan Darurat:** Fitur *"Remember Me"* persisten dimatikan demi keamanan perangkat bersama. Sesi berdurasi idle 60 menit, dilengkapi peringatan idle, aksi **"Keluar dari Semua Perangkat Lain"**, serta pencabutan sesi instan bila akun dinonaktifkan atau sandi diubah. Aksi `reset-security` atau modifikasi akun `Admin`/`Master` mewajibkan konfirmasi ulang sandi/2FA `Master` dan selalu mencegah penonaktifan akun `Master` aktif terakhir. Jika `Master` tunggal kehilangan akses 2FA dan Recovery Codes, pemulihan dilakukan via perintah CLI `php artisan sekata:reset-2fa {email}`.

### FR-02: Tata Kelola Tahun Anggaran Dinamis (`tahun_anggarans`)

Sistem memelihara tabel `tahun_anggarans` yang diisi awal pada proses *bootstrap* (`sekata:bootstrap-master`) dengan daftar `2025 (Arsip)`, `2026 (Aktif)`, dan `2027 (Rencana)`. `Master` dan `Admin` dapat menambahkan tahun anggaran baru untuk tahun-tahun berikutnya maupun mengubah statusnya (`AKTIF`, `ARSIP`, `RENCANA`). Ketika Tahun Anggaran baru dibuat, sistem secara otomatis menyiapkan 12 bulan kurva awal `rpd_targets`. Sesuai kebijakan operasional instansi, **Tahun Anggaran berstatus `ARSIP` tetap dapat diedit langsung** oleh `Master` dan `Admin` guna mendukung koreksi audit dengan seluruh perubahan terekam di `audit_logs`.

### FR-03: Dimensi 1 — Pengelolaan Program Kerja

`Master` dan `Admin` dapat menambah dan memperbarui data sasaran strategis program kerja (`tahun_anggaran`, `kode_program`, `nama_program`, `penanggung_jawab`, `target_output`, `capaian_persen` 0–100%, `status_program`, dan `keterangan`). Penghapusan menggunakan mekanisme arsip aman (`SoftDeletes`) yang otomatis ditolak oleh server apabila masih terdapat pos `renja_kegiatan` aktif yang terhubung ke program tersebut.

### FR-04: Dimensi 2 — RENJA, Pengendalian Jadwal, & Impor/Ekspor Excel

1. **Manajemen Pos RENJA & Jadwal:** `Master` dan `Admin` dapat menambah serta mengedit rincian kegiatan (`program_id`, `kode_kegiatan`, `nama_kegiatan`, `kelompok_anggaran` Operasional/Non-Operasional, `tipe_kegiatan`, `tanggal_kegiatan`, dan `status_kegiatan`). Tab **Jadwal** memisahkan agenda bertanggal dengan pos yang belum bertanggal, disertai pintasan langsung untuk melengkapi tanggal pelaksanaan melalui modal Edit RENJA.
2. **Penguncian Pagu pada Edit:** Pada saat menyunting rincian pos RENJA, kolom `pagu` dan `pagu_semula` bersifat terkunci (*read-only*). Setiap penambahan atau pengurangan pagu wajib diproses melalui alur **Revisi POK**.
3. **Impor & Ekspor `.XLSX`:** Ekspor rekap RENJA menghasilkan berkas `.XLSX` sesuai tahun anggaran aktif. Impor `.XLSX` berjalan dalam mode **insert-only** di dalam satu transaksi atomik: baris dengan `kode_kegiatan` duplikat atau `kode_program` yang tidak terdaftar pada Tahun Anggaran aktif akan membatalkan seluruh impor dengan pesan nomor baris kesalahan yang jelas agar data anggaran yang berjalan tidak tertimpa diam-diam.
4. **Arsip Aman RENJA:** Penghapusan (`SoftDeletes`) hanya diizinkan apabila kegiatan masih memiliki `serapan = 0` dan belum memiliki catatan pada `revisi_pagu_logs` maupun `realisasi_logs`.

### FR-05: Dimensi 4 — Tertib Anggaran, Revisi POK, & Kurva-S Dinamis

1. **Revisi POK (`revisi_pagu_logs`):** Perubahan pagu kegiatan dicatat beserta `nomor_revisi`, `pagu_sebelum`, `pagu_sesudah`, dan alasan revisi dalam transaksi terpadu.
2. **Target RPD Bulanan (`rpd_targets`):** `Master` dan `Admin` dapat mengatur persentase target kumulatif bulan Januari–Desember per Tahun Anggaran melalui modal **Atur Target RPD**, dengan validasi nilai monoton naik (`0%` hingga `100%`).
3. **Pencatatan Realisasi & Kurva-S Otomatis (`realisasi_logs`):**
   - Pembaruan realisasi serapan mewajibkan input nominal kumulatif baru (`serapan_sesudah` antara `0` hingga `pagu`), **`tanggal_realisasi`** (`<= hari ini` dan berada dalam Tahun Anggaran terkait), serta `tahap_pencairan` (`Belum Diajukan` → `Pengajuan SPJ` → `Verifikasi BPP` → `Terbit SPM` → `Cair SP2D`). Sistem mendukung koreksi turun apabila terjadi kesalahan ketik nilai serapan.
   - Apabila pos RENJA baru dibuat atau diimpor dari Excel dengan nilai awal `Serapan > 0`, sistem secara otomatis mencatat satu entri `realisasi_logs` awal menggunakan `tanggal_kegiatan` (bila tersedia), tanggal hari ini (untuk TA berjalan/depan jika tanggal kegiatan kosong), atau `31 Desember` tahun bersangkutan (untuk TA arsip lampau) agar total pada Kurva-S selalu sinkron dengan KPI anggaran.
   - Perhitungan grafik Kurva-S di sisi server memakai aritmetika desimal akurat (`bcmath`) dengan cakupan otomatis: 12 bulan penuh untuk TA lampau, bulan berjalan saja untuk TA aktif (bulan berikutnya bernilai `null`), dan seluruhnya `null` untuk TA perencanaan mendatang.

### FR-06: Dimensi 3 — Alur Berjenjang Notulen, Lembar Pleno, & Keputusan Pleno

1. **Catatan Notulen & Lembar Pleno:** `Admin` dan `Master` mencatat usulan rapat beserta pengusulnya ke `notulen_lembar_pleno` dan dapat mengedit atau mengarsipkannya (`SoftDeletes`) selama status belum `MASUK PLENO`. Pratinjau dan unduhan `.DOC` Lembar Pleno dirakit di server dan mendukung pilihan seluruh butir dalam satu TA maupun filter per `nomor_lembar`.
2. **Pengesahan & Instruksi Pleno Khusus `Master`:** Hanya `Master` yang dapat mengesahkan butir dari Lembar Pleno menjadi `keputusan_pleno`, membuat langsung Keputusan Pleno baru, menyunting isi keputusan/`pelaksana_id`/tenggat waktu, maupun mengarsipkan butir yang belum selesai dan belum memiliki lampiran bukti. Daftar pilihan `pelaksana_id` mencakup seluruh akun internal yang aktif (`Master`, `Admin`, maupun `User`).
3. **Tindak Lanjut Pelaksana & Hak `Reopen`:** Pelaksana yang ditunjuk (serta `Master`) dapat melaporkan progres (`BELUM SELESAI`, `PROSES`, `SELESAI`), catatan penyelesaian, dan mengunggah berkas bukti. Setelah berstatus `SELESAI`, pelaksana tidak lagi dapat mengubah isian tersebut kecuali **`Master` membuka kembali (`reopen`)** statusnya menjadi `PROSES` apabila bukti yang dilampirkan dinilai tidak valid. Berita Acara `.DOC` dirakit di server dan mendukung ekspor seluruh TA atau per `nomor_sidang`.

### FR-07: Penyimpanan & Streaming Berkas Bukti Privat

Setiap unggahan `lampiran_bukti` pada Keputusan Pleno dibatasi maksimal 10 MB, diperiksa tipe MIME aslinya melalui `finfo` (hanya menerima PDF, JPG, dan PNG; menolak SVG, HTML, dan ekstensi ganda), lalu disimpan dengan nama UUID acak di direktori privat `storage/app/private/bukti_pleno/{tahun_anggaran}/`. Berkas tidak pernah dapat dibuka via tautan folder statis dan hanya dialirkan melalui endpoint terotorisasi (`GET /api/v1/pleno/{id}/bukti`) untuk `Master`, `Admin`, serta `pelaksana_id` yang ditugaskan.

### FR-08: Verifikasi QR Laporan Resmi — Mode Eksternal Terbatas (`/verifikasi`)

1. **Penerbitan Token Resmi:** Khusus `Master` dan `Admin` dapat menerbitkan rekaman verifikasi (`report_verifications`) berisi kode kriptografis acak non-sekuensial (`BWS-BJN-...`) dan hash integritas `SHA-256` sebelum mencetak laporan web (`renja_rekap`, `anggaran_ringkasan` pada tab Ringkasan Eksekutif) maupun mengunduh berkas `.DOC` server-side (`lembar_pleno`, `berita_acara_pleno`). Dokumen Word `.DOC` menyematkan gambar QR PNG *inline* agar tampil stabil di aplikasi pengolah kata.
2. **Halaman Verifikasi Publik Anti-Tampering:** Rute `/verifikasi` (serta pengalihan `/verifikasi.html`) dapat diakses pemeriksa eksternal tanpa login dengan batasan rate 30 permintaan per menit per IP dan larangan indeks mesin pencari. Server mengabaikan angka apa pun di query string selain parameter `?code=` dan menarik rincian langsung dari database sesuai tipe laporan (ringkasan pagu/serapan untuk laporan anggaran/RENJA; nomor lembar/sidang serta jumlah butir untuk laporan pleno) tanpa membocorkan nama pegawai, teks notulen, instruksi pimpinan, maupun berkas bukti.
3. **Riwayat & Pencabutan Token:** `Master` dan `Admin` dapat memantau daftar token QR terbit, namun hanya `Master` yang berwenang mencabut status keabsahan token (`revoked_at`) jika terdapat revisi atau kekeliruan dokumen.

### FR-09: Backup & Restore Paket Lengkap (`.ZIP`)

1. **Ekspor Backup (`.ZIP`):** `Master` dan `Admin` dapat mengunduh arsip `.zip` lengkap lintas seluruh Tahun Anggaran yang berisi `manifest.json` (metadata & checksum SHA-256 setiap file), `data.json` (seluruh tabel domain serta profil roster akun *tanpa* hash sandi, *tanpa* secret 2FA, dan *tanpa* `audit_logs`), serta folder `files/` berisi salinan lampiran privat.
2. **Impor Restore (`.ZIP`) Khusus `Master`:** Mewajibkan `Master` memasukkan ulang **kata sandi saat ini dan kode 6 digit TOTP**. Server memvalidasi arsip dari serangan traversal *Zip Slip*, *symlink*, dan *zip-bomb*, mencocokkan SHA-256 serta MIME nyata seluruh lampiran di direktori *staging*, lalu mengganti seluruh tabel domain lintas Tahun Anggaran (*full replace*) dalam satu transaksi atomik. Pemetaan `pelaksana_id` dilakukan melalui `email`, akun existing mempertahankan kredensialnya, akun tidak dikenal dalam arsip ditandai nonaktif (`is_active = false`) sambil menjaga akun `Master` pengoperasi tetap aktif, potensi bentrok `Admin` kedua otomatis dinonaktifkan agar indeks unik database tetap terjaga, sedangkan `audit_logs` (*append-only*) dan `report_verifications` historis tetap dipertahankan utuh.

### FR-10: Antarmuka 8 Tab UI v4 Berbasis Vue 3 + TypeScript + `shadcn-vue`

Seluruh antarmuka dibangun menggunakan komponen Vue 3, TypeScript, dan `shadcn-vue` dalam struktur Hybrid (halaman Inertia + endpoint JSON `/api/v1/*`) dengan tetap menjaga keutuhan tata letak 8 tab Sidebar (`Ringkasan Eksekutif`, `Program Kerja`, `RENJA`, `Jadwal`, `Notulen & Lembar Pleno`, `Keputusan Pleno`, `Manajemen Pengguna` [mencakup sub-tab Tahun Anggaran & Audit Log], serta `Tautan & Cadangan` [mencakup Sesi Perangkat, Backup/Restore `.ZIP`, & Riwayat Verifikasi QR]). Penambahan modal Edit, Arsip aman, Atur Target RPD, One-Time Password, serta Konfirmasi Restore wajib mengikuti tema warna marun/slate, font `IBM Plex Sans`/`Mono`, *Dark Mode*, dan *Mode Paparan Pleno*.

---

## 5. Kebutuhan Non-Fungsional (*Non-Functional Requirements*)

| Kode | Kategori | Spesifikasi & Target Terukur |
| :--- | :--- | :--- |
| **NFR-01** | Keamanan Aplikasi & HTTP | Cookie sesi `HttpOnly`, `Secure` (HTTPS wajib), `SameSite=Lax`, terenkripsi di SQLite; header `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `X-Robots-Tag: noindex, nofollow`, serta `Content-Security-Policy` ketat tanpa `unsafe-eval` dan tanpa CDN eksternal. |
| **NFR-02** | Integritas & Kinerja SQLite | Database di luar webroot; koneksi wajib menjalankan `PRAGMA foreign_keys = ON` dan `busy_timeout = 5000`; mode jurnal `WAL` (dengan fallback `DELETE` lewat `.env` bila hosting memakai NFS); `CACHE_STORE=file` terpisah dari `.sqlite`; transaksi kritis memakai pola penguncian `BEGIN IMMEDIATE`; aturan tunggal `Admin` aktif ditegakkan di level DB melalui *partial unique index* `idx_users_single_active_admin`. |
| **NFR-03** | Kesiapan Shared Hosting | Berjalan pada PHP ≥ 8.2 (`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `bcmath`, `zip`, `gd`); `DocumentRoot` diarahkan ke `public/`; batas unggah `.ZIP` dikonfigurasi lewat `.user.ini`/cPanel; artefak JS/TS/CSS/font dikompilasi sebelum unggah (`npm run build`) tanpa perlu Node.js di server; pemeliharaan terjadwal via Cron cPanel (`schedule:run`). |
| **NFR-04** | Aksesibilitas & Lintas Perangkat | Responsif pada layar desktop paripurna hingga ponsel; dialog dan kontrol formulir memakai primitif aksesibel `shadcn-vue` (fokus keyboard, ESC, asosiasi label eksplisit, kontras aman pada mode terang dan gelap). |
| **NFR-05** | Portabilitas Infrastruktur | Kolom `ENUM` & `YEAR` lama dikonversi ke tipe portabel + PHP 8.2 Backed Enums agar siap dimigrasikan ke VPS dengan MySQL/PostgreSQL serta Cloudflare Zero Trust (`TRUSTED_PROXIES`) tanpa mengubah logika bisnis maupun komponen Vue. |
| **NFR-06** | Verifikasi & Pengujian | Seluruh alur otentikasi 2FA, RBAC, penguncian pagu/arsip, Kurva-S, storage privat, Backup/Restore `.ZIP`, anti-tampering QR, pengecekan TypeScript (`vue-tsc --noEmit`), dan build Vite wajib tercakup dalam rangkaian Laravel Feature/Unit Tests (`php artisan test`). |

---

## 6. Asumsi, Risiko Bisnis, & Rencana Mitigasi

| ID | Risiko / Asumsi Operasional | Dampak | Strategi Mitigasi Wajib |
| :--- | :--- | :--- | :--- |
| **RSK-01** | Halaman login tetap terlihat di internet publik pada **Pendekatan B** karena Shared Hosting belum memakai pagar Cloudflare Access. | Tinggi | Penegakan brute-force limit `email + IP` berbasis `CACHE_STORE=file`, tanpa fitur pendaftaran/demo, wajib ganti sandi awal kuat, wajib 2FA TOTP, `noindex` anti-indeks Google, serta kesiapan mengaktifkan Cloudflare Access saat domain siap. |
| **RSK-02** | Penyedia Shared Hosting menggunakan storage jaringan (NFS/Ceph) yang tidak kompatibel dengan SQLite mode `WAL`. | Tinggi | Menyediakan variabel `.env` `DB_SQLITE_JOURNAL_MODE` (fallback `DELETE`) beserta perintah diagnostik `php artisan sekata:check-sqlite` sebelum go-live. |
| **RSK-03** | Ukuran arsip `.ZIP` Backup/Restore melebihi batas default unggah PHP Shared Hosting (`2M`–`8M`) seiring bertambahnya lampiran PDF/JPG. | Sedang | Mengatur `.user.ini` / PHP Selector cPanel untuk menaikkan `upload_max_filesize`, `post_max_size`, dan timeout eksekusi, serta menampilkan indikator batas unggah langsung pada UI Restore. |
| **RSK-04** | Satu-satunya akun `Master` kehilangan ponsel Authenticator sekaligus lupa menyimpan Recovery Codes. | Sedang | Menyediakan perintah CLI pemulihan darurat `php artisan sekata:reset-2fa {email}` via terminal SSH/hosting cPanel serta menganjurkan pencatatan 8 Recovery Codes di tempat aman saat setup awal. |
| **RSK-05** | Lingkungan workstation pengembangan lokal belum memiliki PHP ≥ 8.2, Composer, maupun Docker (`node`/`npm`/`git` sudah terpasang). | Sedang | Memasang bundel PHP ≥ 8.2 + ekstensi wajib + Composer (misalnya via Laragon atau Laravel Herd) di komputer pengembang sebagai prasyarat langkah pertama sebelum eksekusi rencana implementasi. |

---

## 7. Kriteria Penerimaan Go-Live (*Acceptance Criteria*)

Sistem dinyatakan memenuhi kebutuhan bisnis dan siap dipublikasikan secara terbatas ke personel internal apabila seluruh kriteria berikut lulus verifikasi:

1. **AC-01 (Instalasi & Gerbang Keamanan):** Instalasi bersih SQLite + `sekata:bootstrap-master` membentuk 3 Tahun Anggaran awal dan akun `Master` tanpa password bawaan lemah; pengguna tidak dapat mengakses dashboard maupun `/api/v1/*` sebelum mengganti sandi awal serta mengaktifkan 2FA TOTP.
2. **AC-02 (Sinkronisasi Lintas Perangkat):** Seluruh operasi pada 4 Dimensi tersinkron secara real-time antar dua perangkat/browser berbeda melalui `/api/v1/*`, sementara data bisnis di `localStorage` dan fitur login simulasi sudah tidak ada lagi.
3. **AC-03 (RBAC & Integritas Database):** Database menolak aktivasi akun `Admin` kedua melalui `idx_users_single_active_admin`, dan seluruh pembatasan wewenang (`Admin` dilarang menyentuh `Master`/Keputusan Pleno/Restore `.ZIP`; `pagu` terkunci di Edit RENJA; `SoftDeletes` diblokir pada data aktif/terserap/`SELESAI`; `Master` dapat melakukan `reopen`) lulus uji Feature Test.
4. **AC-04 (Kurva-S & Impor Excel):** Grafik Kurva-S memperlihatkan nilai target RPD dan akumulasi riwayat `realisasi_logs` secara akurat sesuai skenario awal maupun koreksi turun, serta impor Excel duplikat di-rollback total tanpa merusak data eksisting.
5. **AC-05 (Storage Bukti Privat):** Berkas `lampiran_bukti` terbukti berada di luar `public/`, gagal diakses langsung melalui URL statis, dan hanya bisa diunduh oleh `Master`, `Admin`, atau pelaksana terkait.
6. **AC-06 (Backup & Restore `.ZIP`):** Ekspor Backup `.ZIP` tidak memuat kredensial sensitif dan Restore `.ZIP` berhasil memulihkan penuh data serta lampiran lintas tahun anggaran melalui tahap konfirmasi Password + TOTP sambil menjaga keutuhan `audit_logs` dan `report_verifications`.
7. **AC-07 (QR Verifikasi Eksternal Terbatas):** Pemindaian QR dari cetakan web maupun dokumen Word `.DOC` membuka halaman `/verifikasi` yang menampilkan status sah/dicabut langsung dari database tanpa membocorkan nama pegawai maupun rincian isi pleno, serta kebal terhadap pemalsuan parameter URL.
8. **AC-08 (Kualitas Build & Aksesibilitas UI):** Hasil `vue-tsc --noEmit` dan `npm run build` lulus tanpa galat serta bebas permintaan CDN eksternal, dan tampilan antarmuka 8 tab Vue 3 + `shadcn-vue` lolos pemeriksaan aksesibilitas serta tata letak visual pada viewport desktop dan mobile.
