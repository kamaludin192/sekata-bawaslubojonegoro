# AGENTS.md — Aturan Teknis & Guardrails Pengembangan SEKATA

Dokumen ini adalah kontrak teknis wajib bagi seluruh AI coding agent dan pengembang saat membangun ulang aplikasi **SEKATA (Rumah & Sistem Koordinasi Tata Kelola Kelembagaan — Bawaslu Kabupaten Bojonegoro)**. Patuhi seluruh aturan di bawah ini tanpa pengecualian.

---

## 1. Ringkasan Stack & Target Infrastruktur

* **Backend:** Laravel (PHP >= 8.2) — ekstensi wajib: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `bcmath`, `zip`, `gd`.
* **Frontend:** Inertia.js (**Client-Side Rendering / CSR**, tanpa SSR) + Vue 3 (Composition API `<script setup lang="ts">`) + TypeScript + `shadcn-vue` + Vite.
* **Pola API:** Hybrid (Halaman Inertia + endpoint JSON `/api/v1/*` *stateful* berbasis sesi).
* **Database:** SQLite terisolasi di luar webroot (`storage/app/private/database/sekata.sqlite`).
* **Infrastruktur:** Shared Hosting (tahap awal, `DocumentRoot` diarahkan ke `public/`, tanpa daemon Node.js di server, `npm run build` dikompilasi lokal). Kode wajib portabel untuk migrasi ke VPS (MySQL/PostgreSQL) + Cloudflare Zero Trust (`TRUSTED_PROXIES`).

---

## 2. Sumber Kebenaran (Source of Truth)

Sebelum membuat migrasi, endpoint, atau komponen baru, selalu rujuk 5 dokumen kanonik di folder `docs/`:
1. `docs/PRD.md` — Tujuan bisnis, matriks RBAC, FR-01 s.d. FR-10, NFR, risiko, dan 8 Acceptance Criteria.
2. `docs/SPEC.md` — Papan eksekusi bertahap (Fase 1–5) & checklist verifikasi Feature Test / build.
3. `docs/ARCHITECTURE.md` — Skema SQLite, indeks, relasi ERD, serta peta folder SOLID Laravel & Vue 3.
4. `docs/API_SPEC.md` — Kontrak rute Inertia & REST `/api/v1/*`, format JSON request/response, serta kode error.
5. `docs/DESIGN.md` — Struktur 8 tab UI v4, token warna marun/slate, tipografi `IBM Plex`, Dark Mode, Mode Paparan Pleno, dan aturan `shadcn-vue` (lihat acuan visual tangkapan layar pada `docs/references/`).

**Aturan anti-halusinasi:** Dilarang mengarang nama tabel, kolom, status enum, atau kontrak URL yang bertentangan dengan 5 dokumen di atas. Jika ada detail yang belum tercantum, tanyakan atau catat asumsi secara eksplisit sebelum mengimplementasikan.

---

## 3. Larangan Keras (Non-Negotiable Constraints)

AI coding agent **DILARANG** melakukan hal berikut:
1. **Dilarang memakai `localStorage` atau `sessionStorage`** untuk menyimpan data operasional 4 Dimensi, token autentikasi (*Bearer token*), atau status otorisasi.
2. **Dilarang menyediakan registrasi publik, reset sandi via email/SMTP, fitur "Remember Me", atau mode simulasi/demo login.**
3. **Dilarang memuat aset dari CDN eksternal saat runtime** (Tailwind CDN, Google Fonts, Chart.js CDN, SheetJS CDN, Lucide CDN, QRCode CDN). Seluruh JS, CSS, ikon, dan font (`IBM Plex Sans`, `IBM Plex Mono`) wajib dibundel lokal via Vite ke `public/build/`.
4. **Dilarang mengaktifkan Inertia SSR** atau mewajibkan proses Node.js berjalan di server produksi.
5. **Dilarang menyimpan berkas bukti pleno di folder publik (`public/`).** Semua berkas privat wajib masuk ke `storage/app/private/`.
6. **Dilarang mengubah kolom `pagu` atau `pagu_semula`** melalui endpoint Edit RENJA; perubahan pagu hanya sah lewat `App\Actions\Anggaran\ExecuteRevisiPokAction`.
7. **Dilarang melakukan *hard delete*** pada data domain utama (`program_kerja`, `renja_kegiatan`, `notulen_lembar_pleno`, `keputusan_pleno`) dan dilarang menghapus/mengubah baris di `audit_logs` (*append-only*).
8. **Dilarang memakai tipe kolom MySQL-spesifik (`ENUM`, `YEAR`)** di migrasi Laravel. Gunakan `string` atau `unsignedSmallInteger` dipadukan dengan **PHP 8.2 Backed Enums** (`app/Enums/`) di layer aplikasi.
9. **Dilarang memakai *floating-point* PHP (`float`)** untuk perhitungan pagu, realisasi serapan, atau persentase Kurva-S; wajib gunakan `bcmath` dan simpan nominal secara presisi (`App\Data\*` DTO readonly bila antar-layer).
10. **Dilarang menulis logika bisnis di dalam Controller maupun di dalam `Components/ui/`.** Controller hanya bertugas memvalidasi (`FormRequest`), mengecek otorisasi (`Policy`), memanggil `Action` (`App\Actions\*`) atau `Contract`, dan mengembalikan respons.

---

## 4. Kontrak Arsitektur Hybrid & Struktur Folder SOLID

Agar tidak terjadi konflik sesi, CSRF, ketergantungan infrastruktur langsung, atau duplikasi logika:
* **Satu mekanisme autentikasi:** Seluruh rute `/api/v1/*` internal WAJIB menggunakan autentikasi sesi *stateful* (middleware `web` atau Sanctum SPA `EnsureFrontendRequestsAreStateful` dengan cookie sesi terenkripsi `HttpOnly`, `Secure`, `SameSite=Lax`). Tidak ada API token *stateless* di klien.
* **Pembagian tanggung jawab:**
  * **Inertia (`routes/web.php`):** Halaman login, `/password/change`, `/2fa/setup`, `/2fa/challenge`, kerangka aplikasi 8 tab, dan halaman verifikasi publik `/verifikasi` (serta redirect `/verifikasi.html`).
  * **Hybrid REST API (`/api/v1/*`):** Pengambilan & mutasi JSON terstruktur 4 Dimensi, data Kurva-S, manajemen pengguna/TA/audit log, streaming berkas privat (`GET /api/v1/pleno/{id}/bukti`), ekspor/impor `.XLSX`, ekspor `.DOC` server-side (`/api/v1/notulen/export-doc`, `/api/v1/pleno/export-doc`), serta Backup/Restore `.ZIP`.
* **Single Source of Logic:** Baik Controller Inertia maupun Controller `/api/v1/*` WAJIB memanggil kelas `App\Actions\*`, `App\Contracts\*`, dan `App\Policies\*` yang sama (bukan duplikasi `Services`).
* **Struktur Folder Wajib (SOLID):**
  * Backend (`app/`): `Actions/{Auth,Anggaran,Pleno,Verification,Backup,...}`, `Contracts/`, `Data/{Anggaran,Backup}`, `Enums/` (`UserRole`, `TahunAnggaranStatus`, `TahapPencairan`, `StatusPleno`, `ReportType`, serta enum domain pelengkap `ProgramStatus`, `KelompokAnggaran`, `RenjaStatus`, `StatusLembar`), `Http/{Controllers/{Web,Api/V1},Middleware,Requests,Resources}`, `Infrastructure/{Database,Documents,Qr/Builders,Storage}` (di-bind via `AppServiceProvider`), `Models/`, `Policies/`, `Console/Commands/`.
  * Frontend (`resources/js/`): `Components/ui/` (primitif `shadcn-vue` murni tanpa logika bisnis), `Components/layout/`, `Composables/` (`useApiClient.ts`, `useKurvaS.ts`, `useIdleSessionGuard.ts`), `Features/{ProgramKerja,Renja,Anggaran,Pleno,Backup}/`, dan `Pages/` (halaman entry Inertia tipis merakit `Layout` + `Features`).

---

## 5. Aturan Database SQLite & Shared Hosting

1. **Inisialisasi koneksi wajib:** Setiap koneksi SQLite dikonfigurasi oleh `App\Infrastructure\Database\SqlitePragmaConfigurator` untuk menjalankan:
   * `PRAGMA foreign_keys = ON;`
   * `PRAGMA busy_timeout = 5000;`
   * `PRAGMA journal_mode = <env DB_SQLITE_JOURNAL_MODE>;` (default `WAL`, fallback `DELETE` untuk storage NFS/Ceph).
2. **Isolasi Cache:** Konfigurasi produksi wajib memakai `CACHE_STORE=file` agar *rate limiter* dan cache tidak berebut *write lock* dengan file `sekata.sqlite`.
3. **Transaksi Kritis (`BEGIN IMMEDIATE`):** Operasi berikut wajib dibungkus `TransactionRunnerInterface` (ter-bind ke `App\Infrastructure\Database\SqliteImmediateTransactionRunner`) agar tidak gagal *SQLITE_BUSY* di tengah transaksi:
   * Revisi POK (`revisi_pagu_logs` + pembaruan pagu `renja_kegiatan`)
   * Input/koreksi Realisasi (`realisasi_logs` + sinkronisasi total serapan)
   * Impor `.XLSX` RENJA (*insert-only*, *rollback* total bila ada satu baris gagal)
   * Pengesahan Lembar Pleno menjadi Keputusan Pleno
   * Pembuatan/aktivasi akun `Admin` dan penonaktifan akun `Master`
   * Eksekusi Restore `.ZIP` (*full replace* atomik lintas Tahun Anggaran)
4. **Indeks Unik Admin Tunggal:** Tegakkan aturan maksimal 1 akun `Admin` aktif langsung di level database melalui *partial unique index* `idx_users_single_active_admin`.
5. **Perintah Artisan Wajib:**
   * `php artisan sekata:bootstrap-master` — Inisialisasi 3 Tahun Anggaran awal (2025 Arsip, 2026 Aktif, 2027 Rencana) + akun Master awal dengan sandi acak tampil-sekali.
   * `php artisan sekata:check-sqlite` — Diagnostik ekstensi PHP, izin tulis, `foreign_keys`, `busy_timeout`, dan kompatibilitas `WAL` vs `DELETE` di Shared Hosting.
   * `php artisan sekata:reset-2fa {email}` — Pemulihan darurat CLI bagi Master tunggal yang kehilangan Authenticator dan Recovery Codes.

---

## 6. Aturan Keamanan, Auth 2FA, & RBAC

### 6.1 Gerbang Otentikasi Berurutan (Middleware Pipeline)
Seluruh halaman internal dan `/api/v1/*` wajib dijaga urutan middleware:
`auth` -> `EnsureUserIsActive` -> `EnsurePasswordChanged` (`/password/change`) -> `EnsureTwoFactorVerified` (`/2fa/setup` atau `/2fa/challenge`) -> `Policy` per aksi.

* **Sandi Sementara:** Dihasilkan kriptografis 16 karakter, disimpan dengan hash `Bcrypt`/`Argon2id`, mengaktifkan `must_change_password = true`, menghapus secret 2FA & lockout lama, mencabut seluruh sesi aktif target, dan hanya ditampilkan **satu kali** di modal pembuat akun.
* **Kebijakan Sandi Baru:** Minimal 12 karakter, wajib memuat huruf besar, huruf kecil, angka, dan simbol, serta berbeda dari sandi sebelumnya.
* **2FA TOTP & Anti-Replay:** Render QR SVG lokal di server menggunakan `QrRendererInterface` (`App\Infrastructure\Qr\BaconQrRenderer`) + kode Base32 manual + 8 *Recovery Codes* sekali pakai (disimpan ter-hash). Verifikasi kode 6 digit lewat `VerifyTotpChallengeAction` dengan toleransi ±30 detik dan wajib simpan `last_totp_step` agar kode yang sama tidak dapat dipakai ulang dalam jendela waktu yang sama.
* **Proteksi Login & Sesi:**
  * *Rate limiter* login wajib memakai kombinasi kunci `email + IP` (dan batas IP global terpisah) agar penyerang tidak dapat memicu lockout permanen ke akun Master dari luar.
  * *Idle timeout* sesi = 60 menit; fitur "Keluar dari Semua Perangkat Lain" wajib tersedia; perubahan sandi/nonaktif akun langsung mencabut sesi.
  * Aksi sensitif (`reset-security`, edit Admin/Master, Restore `.ZIP`) wajib konfirmasi ulang sandi/2FA Master dan selalu mencegah penonaktifan akun `Master` aktif terakhir.

### 6.2 Matriks RBAC Ringkas (Wajib Ditegakkan via Laravel Policy)
* **Master:** Kendali penuh 4 Dimensi; satu-satunya yang boleh mengesahkan Lembar Pleno -> Keputusan Pleno, mengedit/mengarsipkan/`reopen` (`SELESAI` -> `PROSES`) Keputusan Pleno, mencabut token QR (`revoked_at`), melihat `audit_logs` penuh, mengelola akun Admin (maks 1 aktif) & Master, serta menjalankan Restore `.ZIP`.
* **Admin:** Mengelola Program Kerja, RENJA, Jadwal, Target RPD, Revisi POK, Realisasi, Impor/Ekspor `.XLSX`, Tahun Anggaran (termasuk `ARSIP`), Notulen s.d. Lembar Pleno, akun `User`, menerbitkan token QR, melihat `audit_logs` operasional, dan Ekspor Backup `.ZIP`. Dilarang menyentuh Master, membuat Admin kedua, mengesahkan/mengedit Keputusan Pleno, mencabut QR, atau Restore `.ZIP`.
* **User:** Baca dashboard & 4 Dimensi internal; hanya boleh melaporkan progres dan mengunggah/mengunduh `lampiran_bukti` pada Keputusan Pleno yang ditugaskan kepadanya (`pelaksana_id = auth()->id()`) selama status belum `SELESAI`. Dilarang menerbitkan token QR.

### 6.3 Lampiran Privat (`lampiran_bukti`)
* Maksimal 10 MB; periksa tipe MIME nyata via `finfo` (hanya `application/pdf`, `image/jpeg`, `image/png`); tolak SVG, HTML, dan ekstensi ganda.
* Simpan lewat `UploadBuktiPlenoAction` + `PrivateBuktiStorageInterface` (`LocalPrivateBuktiStorage`) dengan nama UUID acak di `storage/app/private/bukti_pleno/{tahun_anggaran}/`.
* Alirkan hanya melalui `GET /api/v1/pleno/{id}/bukti` dengan otorisasi Policy dan header `X-Content-Type-Options: nosniff`.

### 6.4 Verifikasi QR Publik (`/verifikasi`) & Dokumen `.DOC`
* Token non-sekuensial acak (`BWS-BJN-...`) + hash SHA-256 diterbitkan oleh `IssueReportQrAction` (memanfaatkan `[OCP]` `ReportPayloadBuilderInterface` pada `Infrastructure/Qr/Builders/` dan `QrRendererInterface`) serta disimpan di `report_verifications`.
* Rute publik `/verifikasi` & `/verifikasi.html`: *rate limit* 30 req/menit/IP, `X-Robots-Tag: noindex, nofollow`.
* Abaikan seluruh parameter URL selain `?code=`; tarik status sah/dicabut dan metadata ringkasan langsung dari database. **Dilarang keras** menampilkan nama pegawai, isi notulen, instruksi pimpinan, atau tautan bukti.
* Ekspor `.DOC` dirakit di backend melalui `LembarPlenoDocGenerator` & `BeritaAcaraDocGenerator` (`app/Infrastructure/Documents/`) dan wajib menyematkan QR dalam format PNG *inline*.

### 6.5 Backup & Restore `.ZIP`
* **Ekspor Backup (`ExportBackupZipAction`):** Sertakan `manifest.json` (`BackupManifestData` — metadata + SHA-256 tiap berkas), `data.json` (seluruh tabel domain + profil roster akun **tanpa** password hash, **tanpa** secret 2FA, **tanpa** `audit_logs`), dan folder `files/`.
* **Impor Restore (`RestoreBackupZipAction`, Khusus Master):** Wajib konfirmasi ulang Password + TOTP Master. Ekstrak ke direktori *staging* terisolasi lewat `ZipSecurityInspector` dengan validasi ketat terhadap *Zip Slip* (`..` / absolute path), *symlink*, batas rasio/ukuran *zip-bomb*, pencocokan SHA-256 manifest, dan `finfo` MIME nyata. Pemetaan `pelaksana_id` memakai email; akun existing mempertahankan kredensialnya; akun tak dikenal dalam arsip ditandai `is_active = false` sambil memastikan Master pengoperasi tetap aktif dan bentrok Admin kedua otomatis dinonaktifkan; `audit_logs` dan `report_verifications` historis **wajib tetap utuh**.

### 6.6 Security Headers & CSP
Terapkan middleware header global:
* `X-Frame-Options: SAMEORIGIN`
* `X-Content-Type-Options: nosniff`
* `Referrer-Policy: strict-origin-when-cross-origin`
* `X-Robots-Tag: noindex, nofollow`
* `Content-Security-Policy` ketat **tanpa `unsafe-eval`** dan **tanpa domain CDN eksternal** (verifikasi kompatibilitas build produksi Vite + Vue 3 + Chart.js sejak Fase 1).

---

## 7. Aturan Domain Bisnis Kritis

1. **Tahun Anggaran `ARSIP`:** Boleh diedit langsung oleh Master dan Admin, namun setiap perubahan wajib mencatat payload `before` dan `after` ke `audit_logs`. Membuat TA baru otomatis men-seed 12 bulan kurva awal `rpd_targets`.
2. **Guardrails `SoftDeletes`:**
   * Program Kerja ditolak arsip jika masih memiliki `renja_kegiatan` aktif.
   * RENJA ditolak arsip jika `serapan > 0` atau memiliki entri di `revisi_pagu_logs` / `realisasi_logs`.
   * Notulen ditolak edit/arsip jika sudah berstatus `MASUK PLENO`.
   * Keputusan Pleno ditolak arsip jika berstatus `SELESAI` atau sudah memiliki `lampiran_bukti`.
3. **Kurva-S & Realisasi:**
   * `rpd_targets` wajib monoton naik (0% s.d. 100%, Januari–Desember).
   * `realisasi_logs` wajib memiliki `tanggal_realisasi <= today` dan berada di dalam Tahun Anggaran terkait; mendukung koreksi turun (`serapan_sesudah` antara `0` dan `pagu`).
   * Jika RENJA dibuat/diimpor dengan serapan awal > 0, otomatis buat 1 entri `realisasi_logs` awal (pakai `tanggal_kegiatan`, atau hari ini untuk TA berjalan/depan, atau `31 Desember` untuk TA lampau).
   * Cakupan sumbu Kurva-S dari server: 12 bulan penuh (TA lampau), s.d. bulan berjalan + `null` untuk bulan berikutnya (TA aktif), seluruhnya `null` (TA rencana).
4. **Impor `.XLSX` RENJA:** Mode *insert-only* dalam 1 transaksi atomik. Jika ada `kode_kegiatan` duplikat atau `kode_program` tak terdaftar pada TA aktif, batalkan seluruh impor dan kembalikan daftar nomor baris yang bermasalah.

---

## 8. Aturan Frontend (Vue 3 + `shadcn-vue` + Identitas UI v4)

* Pertahankan struktur **8 Tab Sidebar v4**:
  1. Ringkasan Eksekutif
  2. Program Kerja
  3. RENJA
  4. Jadwal
  5. Notulen & Lembar Pleno
  6. Keputusan Pleno
  7. Manajemen Pengguna (sub-tab: Tahun Anggaran & Audit Log)
  8. Tautan & Cadangan (sub-bagian: Sesi Perangkat, Backup/Restore `.ZIP`, Riwayat Verifikasi QR)
* Pertahankan tema warna **marun/slate**, font lokal **IBM Plex Sans** & **IBM Plex Mono**, **Dark Mode**, serta **Mode Paparan Pleno** (lihat galeri acuan visual di `docs/references/`).
* Seluruh modal, dropdown, tabel interaktif, dan form wajib memakai komponen aksesibel `shadcn-vue` di `resources/js/Components/ui/` (dukungan keyboard, tombol `ESC`, label eksplisit, kontras terang/gelap aman) tanpa logika bisnis di dalam primitif UI.
* Pisahkan arsitektur frontend menjadi `Components/layout/` (Sidebar 8 Tab, Topbar, DarkModeToggle, IdleWarningDialog), `Composables/*.ts` (`useApiClient.ts`, `useKurvaS.ts`, `useIdleSessionGuard.ts`), `Features/{ProgramKerja,Renja,Anggaran,Pleno,Backup}/`, dan entry Inertia tipis di `Pages/`.
* **UX Ramah Keamanan:** Sediakan panduan visual jelas saat setup 2FA, tombol salin/cetak 8 *Recovery Codes* sekali klik, tampilan batas ukuran unggah `.ZIP` dari konfigurasi PHP server di UI Restore, serta notifikasi peringatan via `IdleWarningDialog` + `useIdleSessionGuard.ts` sebelum sesi *idle* 60 menit habis.

---

## 9. Peta Jalan Eksekusi Bertahap & Definition of Done

Kerjakan proyek secara **berurutan dalam 5 fase**. Dilarang melompat ke fase berikutnya sebelum seluruh tes fase berjalan lulus 100%:

* **Fase 1 — Pondasi & Keamanan:** Setup SQLite PRAGMA + `BEGIN IMMEDIATE`, migrasi + `idx_users_single_active_admin`, perintah Artisan (`bootstrap-master`, `check-sqlite`, `reset-2fa`), Auth tertutup, wajib ganti sandi, 2FA TOTP *anti-replay*, RBAC Policy, Tahun Anggaran, `audit_logs`, CSP ketat, dan `npm run build` bebas CDN.
* **Fase 2 — Shell 8 Tab UI v4 & Dimensi 1–2:** Layout 8 tab Vue 3 + `shadcn-vue`, tema marun/slate + Dark Mode + Mode Paparan Pleno, CRUD & arsip aman Program Kerja, RENJA (pagu terkunci), dan tab Jadwal.
* **Fase 3 — Dimensi 4 (Anggaran & Kurva-S) + Impor Excel:** Revisi POK, Target RPD monoton naik, `realisasi_logs` + koreksi turun, Kurva-S server-side (`bcmath`), dan Impor/Ekspor `.XLSX` *insert-only* atomik.
* **Fase 4 — Dimensi 3 (Pleno & Bukti Privat):** Alur Notulen -> Lembar Pleno -> Keputusan Pleno (khusus Master + `reopen`), unggah & streaming `lampiran_bukti` privat (`finfo`, UUID, 10 MB).
* **Fase 5 — QR Publik, Backup/Restore `.ZIP`, & Kesiapan Shared Hosting:** `report_verifications`, `/verifikasi` anti-tampering + rate limit, `.DOC` dengan QR PNG *inline*, Backup/Restore `.ZIP` (konfirmasi Password + TOTP + proteksi Zip Slip/zip-bomb), serta uji penuh 8 Acceptance Criteria BRD.

### Aturan Main Eksekusi per Sub-Prompt
1. **Satu Chat Baru per Sub-Prompt:** Gunakan satu sesi chat baru untuk setiap sub-prompt (`1A`, `1B`, `1C`, dst.) agar konteks AI tetap fokus dan tidak tercemar histori error sesi lama. Di awal chat baru, cukup rujuk `AGENTS.md`, `docs/SPEC.md`, dan dokumen domain yang relevan.
2. **Gerbang Hard-Stop (Tes & Build Wajib Hijau 100%):** Dilarang lanjut ke sub-prompt berikutnya jika ada satu pun tes masih merah atau build gagal.
3. **Wajib `git commit` di Akhir Setiap Sub-Prompt:** Akhiri setiap sub-prompt yang sudah hijau dengan `git commit` atomik yang rapi (tanpa `push` tanpa izin) serta perbarui status checkpoint di `docs/SPEC.md`, agar rollback per sub-prompt mudah bila terjadi regresi.

### Gerbang Verifikasi Wajib di Setiap Sesi Coding
Sebelum menyatakan sebuah sub-prompt atau tugas selesai, AI coding agent WAJIB:
1. Menulis Laravel Feature/Unit Test untuk jalur sukses (**positive path**) maupun jalur ditolak/serangan (**negative security/RBAC path**).
2. Menjalankan `php artisan test` dan memastikan seluruh tes hijau (`100%` lulus, 0 gagal).
3. Menjalankan `npx vue-tsc --noEmit` (bila menyentuh TS/Vue) dan `npm run build`, serta memastikan build bebas error dan tidak ada referensi URL CDN eksternal di bundle output.
4. Memperbarui checklist `docs/SPEC.md`, melakukan `git commit` bersih di branch kerja, serta melaporkan daftar file berubah, migrasi baru (jika ada), commit hash, dan hasil eksekusi tes.
