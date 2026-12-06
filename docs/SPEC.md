# Papan Eksekusi & Spesifikasi Fase — SEKATA (`SPEC.md`)

**Status Proyek:** Siap Eksekusi Bertahap (**Fase 1–5**)  
**Referensi Utama:** [Aturan Agen (`AGENTS.md`)](../AGENTS.md) · [Kebutuhan Bisnis (`PRD.md`)](PRD.md) · [Arsitektur & DB (`ARCHITECTURE.md`)](ARCHITECTURE.md) · [Kontrak API (`API_SPEC.md`)](API_SPEC.md) · [Sistem Desain UI (`DESIGN.md`)](DESIGN.md)

> **Catatan Penggunaan:** Dokumen ini adalah **papan eksekusi teknis** per fase beserta *checklist Feature Test* dan *Acceptance Criteria*. Kebutuhan bisnis terinci merujuk ke [PRD.md](PRD.md), skema & struktur SOLID ke [ARCHITECTURE.md](ARCHITECTURE.md), payload API ke [API_SPEC.md](API_SPEC.md), dan UI ke [DESIGN.md](DESIGN.md).

---

## 1. Ringkasan Keputusan Arsitektur & Target Lingkungan

* **Arsitektur:** Laravel (PHP ≥ 8.2) + Inertia.js (**CSR**, tanpa SSR daemon) + Vue 3 + TypeScript + `shadcn-vue` + Hybrid `/api/v1/*` *stateful* + SQLite tunggal terisolasi (`storage/app/private/database/sekata.sqlite`).
* **Pola Kode Wajib:** Controller tipis hanya memvalidasi `FormRequest`, memeriksa `Policy`, lalu memanggil `App\Actions\*`, `App\Data\*`, dan `App\Contracts\*` (ter-bind di `AppServiceProvider` ke `App\Infrastructure\*`).
* **Cutover Greenfield:** Memensiunkan `index.html`, `login.html`, `verifikasi.html`, `backend/`, dan `uploads/` setelah portasi ke struktur Laravel (`public/index.php`).
* **Target Deployment Sementara (Shared Hosting):**
  * Ekstensi PHP wajib: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `bcmath`, `zip`, `gd`.
  * `DocumentRoot` diarahkan ke `public/` (disertai panduan isolasi di atas `public_html` + `.htaccess` penolak dotfiles/storage).
  * `CACHE_STORE=file`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database` (Cron cPanel `* * * * * cd /path/to/sekata && php artisan schedule:run >> /dev/null 2>&1`), `.user.ini` menaikkan batas unggah `.ZIP`, dan `npm run build` dijalankan di lokal/CI (tanpa Node.js di server).
  * **Status Workstation Pengembang:** `PHP 8.4.28` (Laragon + 11 ekstensi wajib), `Composer 2.11.3`, `Node.js v24.19.0`, `npm 11.17.0`, `Git 2.55.0`, serta kerangka awal `Laravel 13.45.0` sudah terpasang dan siap pada branch `feat/laravel-fase-1`.

---

## 2. Papan Eksekusi Bertahap & Checklist Verifikasi (*Fase 1–5*)

> **Aturan Main Eksekusi ([AGENTS.md](../AGENTS.md)):**
> 1. **Satu chat baru per sub-prompt** (`1A`, `1B`, `1C`, dst.) agar konteks AI fokus dan bebas histori error lama.
> 2. **Jangan lanjut ke sub-prompt berikutnya jika tes masih merah** — gerbang wajib: `php artisan test` lulus 100%, `npx vue-tsc --noEmit` (jika menyentuh TS/Vue), dan `npm run build` bebas error.
> 3. **Wajib `git commit` di akhir setiap sub-prompt** sebagai titik *rollback* aman bila terjadi regresi.

### Log Checkpoint Sub-Prompt (Fase 1–2: `feat/laravel-fase-1`; Fase 3: `feat/laravel-fase-3`; Fase 4: `feat/laravel-fase-4`)

| Sub-Prompt | Ruang Lingkup | Status | Commit Titik Rollback |
| :---: | :--- | :---: | :--- |
| **1A** | Stack Inertia CSR + Vue 3 + Vite IBM Plex, struktur SOLID, `SekataServiceProvider`, SQLite PRAGMA + `BEGIN IMMEDIATE`, `SecurityHeadersMiddleware`, `sekata:check-sqlite`, `useApiClient.ts` | **Selesai** | `a1ca708` |
| **1B** | 9 PHP 8.2 Backed Enums, migrasi inti (`users` + `idx_users_single_active_admin`, `sessions`, `tahun_anggarans`, `rpd_targets`, `audit_logs`), model murni (`AuditLog` *append-only*), DTO + Actions, CLI `bootstrap-master` & `reset-2fa` | **Selesai** | `a1ca708` |
| **1C** | Auth tertutup (`/login`), rotasi sandi (`/password/change`), 2FA TOTP (`BaconQrRenderer` + `last_totp_step` anti-replay), middleware pipeline, & UI Auth `shadcn-vue` | **Selesai** | `6711d5e` |
| **1D** | Policies RBAC, Actions manajemen user (`CreateUser`, `UpdateUser`, `ToggleActive`, `ResetSecurity`, `VerifyMasterReauth`), & API `/api/v1/*` Fase 1 | **Selesai** | `8881ef9` |
| **1E** | Audit Gerbang Fase 1 (SOLID, Security, Zero-CDN, Route/Middleware audit) | **Selesai** | `51be46b` |
| **2A** | Shell 8 Tab UI v4 (`Pages/Workspace/Index.vue`), token marun/slate + Dark Mode + Mode Paparan Pleno, `useActiveTahunAnggaran`, & integrasi UI Tab 7–8 Fase 1 | **Selesai** | `4638c20` |
| **2B** | Backend Dimensi 1 (`program_kerja`) & Dimensi 2 (`renja_kegiatan`, `jadwal`), Policies, `RenjaArchiveGuardInterface`, penguncian pagu, & `bcmath` | **Selesai** | `432e2dc` |
| **2C** | Frontend Dimensi 1 (Tab Program Kerja, `useProgramKerja.ts`, Form Modal & Archive Dialog) | **Selesai** | `346e891` |
| **2D** | Frontend Dimensi 2 (Tab RENJA pagu terkunci & Tab Jadwal pintasan edit tanggal + multi-session sync test) | **Selesai** | `58de3ba` |
| **2E** | Audit Gerbang Fase 2 (Regresi Fase 1–2, Zero-CDN, Zero-LocalStorage, & SOLID Compliance) | **Selesai** | Terverifikasi |
| **3A–3D** | Dimensi 4 (Anggaran & Kurva-S): Revisi POK atomik `BEGIN IMMEDIATE` + `revisi_pagu_logs`, `rpd_targets` monoton naik, `RecordRealisasiAction` (koreksi turun, `bcmath` skala 2) + seed `realisasi_logs` awal, `CalculateKurvaSAction` + `useKurvaS.ts`, Impor/Ekspor `.XLSX` RENJA server-side (`PhpSpreadsheet`, *insert-only* atomik), `Features/Anggaran/` (Ringkasan Eksekutif + Kurva-S Chart.js lokal, modal Revisi POK/RPD/Realisasi, impor–ekspor) & `StrictRenjaArchiveGuard` | **Selesai** | `001f1ec` |
| **3E** | Audit Gerbang Fase 3 (Regresi Fase 1–3: `php artisan test` 56/56 lulus dengan `PHPRC=.runtime/php`, `vue-tsc --noEmit` 0 galat, `npm run build` hijau & Zero-CDN runtime, audit tanpa `float` uang / tanpa `localStorage` bisnis) | **Selesai** | Terverifikasi |
| **4A** | Backend Dimensi 3: migrasi `notulen_lembar_pleno` & `keputusan_pleno` (SoftDeletes + partial unique `kode_butir`/`kode_pleno`), model murni, `NotulenLembarPlenoPolicy` & `KeputusanPlenoPolicy` (ratify/create/update/delete/reopen khusus Master), Actions `Create/Update/ArchiveNotulen`, `RatifyLembarPlenoAction` atomik (`BEGIN IMMEDIATE`, pelaksana = seluruh akun internal aktif), `Create/Update/ArchiveKeputusanPleno`, `ReportPlenoProgressAction`, `ReopenKeputusanPlenoAction` (alasan ke `audit_logs`), controller/FormRequest/Resource tipis | **Selesai** | `ca3a52e` |
| **4B** | Bukti Privat: `PrivateBuktiStorageInterface` + `LocalPrivateBuktiStorage` (finfo nyata PDF/JPG/PNG, maks 10 MB, tolak SVG/HTML/ekstensi ganda, UUID di `storage/app/private/bukti_pleno/{ta}/`, header `nosniff` + `Cache-Control: private, no-store`), `UploadBuktiPlenoAction`, policy `uploadBukti`/`downloadBukti`, endpoint `POST`/`GET /api/v1/pleno/{id}/bukti`, uji IDOR + MIME spoofing + akses statis 404 | **Selesai** | `7eacb57` |
| **4C** | Frontend Dimensi 3: `useNotulen.ts` & `useKeputusanPleno.ts`, Tab 5 `NotulenTab` + `RatifyPlenoModal` (khusus Master), Tab 6 `KeputusanPlenoTab` + `PlenoFollowUpModal` (unggah bukti sebelum progres SELESAI) + `ReopenPlenoDialog` (alasan wajib), terhubung di `Pages/Workspace/Index.vue`; tombol .DOC nonaktif menunggu Fase 5 | **Selesai** | `48fdc1e` |
| **4D** | Audit Gerbang Fase 4 (Regresi Fase 1–4: `php artisan test` 73/73 lulus, `vue-tsc --noEmit` 0 galat, `npm run build` hijau & Zero-CDN; 13 route `notulen`/`pleno` di bawah pipeline `auth→active→password.changed→2fa.verified` + Policy; tidak ada bukti di `public/`; SOLID: controller tipis, Actions tanpa HTTP/auth global, `Components/ui/` utuh) | **Selesai** | Terverifikasi |
| **5A** | Verifikasi QR Laporan Resmi: migrasi + model `report_verifications`, `[OCP] ReportPayloadBuilderInterface` + `AnggaranReportPayloadBuilder`/`PlenoReportPayloadBuilder` + registry ter-tag di `SekataServiceProvider`, `ReportVerificationPolicy`, `IssueReportQrAction`/`RevokeReportQrAction` (token `BWS-BJN-*` kriptografis + SHA-256 + audit), halaman publik `Pages/Public/VerifyReport.vue` (`/verifikasi` & `/verifikasi.html`, throttle 30/menit/IP, anti-tampering eksklusif `?code=`), `LembarPlenoDocGenerator`/`BeritaAcaraDocGenerator` QR PNG inline, endpoint `POST/GET /reports/verifications` + revoke, `GET /notulen/export-doc` & `/pleno/export-doc` | **Selesai** | `d43d2b0` |
| **5B** | Backup/Restore `.ZIP`: kontrak ISP terpisah `BackupExporterInterface`/`BackupRestorerInterface`, `ZipSecurityInspector` (Zip Slip, symlink, zip-bomb, SHA-256 manifest, finfo MIME di staging terisolasi), `ExportBackupZipAction` (data.json bebas password/2FA/audit_logs + `files/` + manifest), `RestoreBackupZipAction` (re-auth Password+TOTP Master, `BEGIN IMMEDIATE` full replace, pemetaan `pelaksana_id` by email, bentrok Admin dinonaktifkan, `audit_logs` & `report_verifications` utuh, swap direktori bukti pasca-commit), `BackupController` + metadata batas unggah PHP (RSK-03) | **Selesai** | `69a1cde` |
| **5C** | Frontend Tab 8: `useBackupRestore.ts` & `useReportVerifications.ts`, `BackupRestorePanel` + `ConfirmRestoreModal` (indikator batas unggah server + Password/TOTP), `QrVerificationHistoryPanel` (salin tautan, dialog Cabut khusus Master), tombol Cetak QR (`IssueQrButton`) di Ringkasan Eksekutif & RENJA, tombol `.DOC ber-QR` per nomor lembar/sidang + seluruh TA di Tab 5–6, terhubung di `TautanBackupTab` + Workspace | **Selesai** | `5a8809d` |
| **5D** | Kesiapan Shared Hosting: `public/.user.ini.example` (RSK-03), hardening `public/.htaccess` + `storage/app/private/.htaccess`, `TRUSTED_PROXIES` middleware (NFR-05), jadwal `sekata:cleanup-staging` via `schedule:run` Cron, `.env.example` produksi (`DB_SQLITE_JOURNAL_MODE=WAL`, `CACHE_STORE=file`, `SESSION_SECURE_COOKIE=true`), panduan `docs/DEPLOYMENT_SHARED_HOSTING.md` | **Selesai** | `76edf9d` |
| **5E** | Audit Final Go-Live: regresi penuh Phase 1–5 83/83, `vue-tsc` 0 galat, `npm run build` hijau Zero-CDN, `sekata:check-sqlite` OK pada migrasi bersih, audit CSP tanpa `unsafe-eval` & nol `localStorage` bisnis, pemetaan bukti 8 Acceptance Criteria di `docs/GO_LIVE_AUDIT.md` | **Selesai** | Terverifikasi |

### Fase 1 — Pondasi Laravel, SQLite, Auth 2FA, RBAC, & Security Headers
**Deliverables Implementasi:**
- [x] Inisialisasi proyek Laravel + Inertia Vue 3 + TypeScript (`tsconfig.json`, Vite `vite.config.*`, `@fontsource/ibm-plex-sans`, `@fontsource/ibm-plex-mono`, `lucide-vue-next`, `tailwindcss`).
- [x] Implementasi `SqlitePragmaConfigurator` (`foreign_keys=ON`, `busy_timeout=5000`, `DB_SQLITE_JOURNAL_MODE=WAL|DELETE`, `synchronous=NORMAL`) dan `TransactionRunnerInterface` -> `SqliteImmediateTransactionRunner` (`BEGIN IMMEDIATE`).
- [ ] Migrasi seluruh 14 tabel (`tahun_anggarans`, `users` + *partial unique index* `idx_users_single_active_admin`, 4 Dimensi + `SoftDeletes`, `rpd_targets`, `realisasi_logs`, `audit_logs`, `report_verifications`, `sessions`, `jobs`, `failed_jobs`) serta PHP 8.2 Backed Enums di `app/Enums/`. *(Catatan: 1B baru menyelesaikan tabel inti `users`, `sessions`, `tahun_anggarans`, `rpd_targets`, `audit_logs`, `jobs`, `failed_jobs`, & seluruh 9 Enums.)*
- [x] Perintah Artisan: `sekata:bootstrap-master`, `sekata:check-sqlite`, dan `sekata:reset-2fa {email}`.
- [x] Gerbang Auth & 2FA: `/login` (*rate limit* `email + IP` berbasis file), `RotatePasswordAction` (`/password/change`, min 12 char), `VerifyTotpChallengeAction` + `BaconQrRenderer` (`/2fa/setup` QR SVG lokal + 8 Recovery Codes + `last_totp_step` anti-replay, `/2fa/challenge`), `ResetUserSecurityAction` (*one-time* 16 char), tanpa registrasi publik & tanpa *"Remember Me"*.
- [x] CRUD `tahun_anggarans` (termasuk edit TA `ARSIP`), `AuditLog`, manajemen sesi (`logout-others`), RBAC Policies dasar, dan `SecurityHeaders` middleware (`CSP` ketat tanpa `unsafe-eval`/CDN, `noindex`, `SAMEORIGIN`).

**Checklist Test Wajib Fase 1 (`php artisan test` + build):**
- [x] Test koneksi SQLite PRAGMA (`foreign_keys = 1`, `busy_timeout = 5000`) & *partial unique index* `idx_users_single_active_admin` menolak aktifnya `Admin` kedua.
- [x] Test login gagal berulang memicu lock (`email + IP`) tanpa mengunci `Master` secara global dari IP lain; akun `is_active = false` ditolak.
- [x] Test gerbang paksa `/password/change`, enrollment QR SVG TOTP + 8 recovery codes, blokir kode TOTP yang dipakai ulang pada step yang sama, dan konsumsi single-use recovery code.
- [x] Test penolakan API `/api/v1/*` bila belum lolos `password.changed` atau `2fa.verified`.
- [x] Test pembuatan user & `reset-security` menghasilkan sandi acak sekali tampil, mencabut `sessions` lama, dan memblokir penonaktifan `Master` aktif terakhir serta blokir `Admin` menyentuh `Master`.
- [x] Test `vue-tsc --noEmit` & `npm run build` lulus 0 galat, tanpa URL CDN eksternal pada output `public/build/`.

---

### Fase 2 — Shell 8 Tab UI v4 (`Vue 3 + shadcn-vue`) & Dimensi 1–2
**Deliverables Implementasi:**
- [x] Implementasi `resources/css/app.css`, `Components/ui/` (`shadcn-vue` murni tanpa logika bisnis), `Components/layout/` (Sidebar 8 Tab, Topbar + TA selector, `DarkModeToggle`, `Mode Paparan Pleno`, `IdleWarningDialog`), serta `Composables/useApiClient.ts` & `useIdleSessionGuard.ts` (pembersihan seluruh `localStorage` bisnis selain `sekata_dark_mode`).
- [x] Halaman Inertia `Pages/Auth/*` (dengan `#loginIntroCurtain` bebas simulasi offline) dan `Pages/Workspace/Index.vue` + endpoint per domain Fase 2 (Tab 7–8 tersambung; `/api/v1/bootstrap` agregat dilanjutkan pada Fase 3).
- [x] Dimensi 1 (`Features/ProgramKerja/`): CRUD Program Kerja + *SoftDeletes guard* (ditolak jika punya RENJA aktif).
- [x] Dimensi 2 (`Features/Renja/` & `Features/Jadwal/`): Tambah & Edit Rincian RENJA (**kolom `pagu` & `pagu_semula` terkunci read-only**), filter, sinkronisasi tab **Jadwal** + pintasan lengkapi tanggal, dan *SoftDeletes guard* RENJA.

**Checklist Test Wajib Fase 2:**
- [x] Test `ProgramKerjaPolicy` & `RenjaKegiatanPolicy` untuk `Master`, `Admin` (boleh), vs `User` (403 pada mutasi).
- [x] Test `PUT /api/v1/renja/{id}` memblokir/mengabaikan perubahan `pagu` & `pagu_semula` di luar Revisi POK.
- [x] Test penghapusan `ProgramKerja` ditolak HTTP 422 jika masih ada `RenjaKegiatan` aktif; penghapusan `RenjaKegiatan` ditolak HTTP 422 jika `serapan > 0` atau punya log.
- [x] Test sinkronisasi dua sesi berbeda pada `/api/v1/*` serta pengelolaan TA `ARSIP` oleh `Master`/`Admin` dengan catatan `audit_logs`.

---

### Fase 3 — Dimensi 4 (Tertib Anggaran, Kurva-S Dinamis) & Impor/Ekspor Excel
**Deliverables Implementasi:**
- [x] `ExecuteRevisiPokAction` + `RevisiPokData` DTO (jalur tunggal perubahan `pagu` + `revisi_pagu_logs` dalam `BEGIN IMMEDIATE`).
- [x] CRUD `rpd_targets` per TA (modal **Atur Target RPD**, validasi monoton naik `0..100%`) & `RecordRealisasiAction` (wajib `tanggal_realisasi <= today` dalam TA terkait, `bcmath` skala 2, dukung koreksi turun `serapan_sesudah`).
- [x] Sinkronisasi otomatis entri `realisasi_logs` awal saat `Create RENJA` atau `Import XLSX` memiliki `Serapan > 0` (`tanggal_kegiatan`, atau `today` untuk TA berjalan/depan, atau `YYYY-12-31` untuk TA arsip).
- [x] `CalculateKurvaSAction` + `KurvaSPointData` + `Composables/useKurvaS.ts` (12 bulan TA lampau, `1..bulanSekarang` + `null` untuk TA aktif, seluruhnya `null` untuk TA rencana).
- [x] `ImportRenjaExcelAction` (*insert-only* dalam 1 transaksi atomik) + Ekspor `.XLSX` server-side lokal via `PhpSpreadsheet` (tanpa CDN/vendor browser).
- [x] `Features/Anggaran/` (Ringkasan Eksekutif dengan grafik Kurva-S Chart.js lokal, modal Revisi POK/Target RPD/Realisasi, impor & ekspor `.XLSX`) terhubung ke tab Ringkasan dan RENJA; aksi mutasi disembunyikan untuk peran `User`.

**Checklist Test Wajib Fase 3:**
- [x] Test `ExecuteRevisiPokAction` atomik memperbarui `pagu`, menyimpan `revisi_pagu_logs`, dan mencatat `audit_logs`.
- [x] Test validasi `rpd_targets` menolak persentase menurun (`bulan N < bulan N-1`) atau di luar `0..100`.
- [x] Test `RecordRealisasiAction` menolak `serapan_sesudah > pagu` atau tanggal masa depan/lintas TA, menerima koreksi turun, serta menghasilkan deret Kurva-S `bcmath` akurat (`null` pada bulan mendatang).
- [x] Test `Create RENJA` & `Import XLSX` dengan `Serapan > 0` otomatis membuat `realisasi_logs` sehingga KPI sama dengan titik akhir Kurva-S.
- [x] Test `ImportRenjaExcelAction` melakukan rollback total (HTTP 422 dengan daftar baris error) jika ada duplikat `kode_kegiatan` atau `kode_program` tidak terdaftar pada TA aktif.
- [x] Test impor sel nominal numerik `.XLSX` tetap presisi 2 desimal tanpa aritmetika float.
- [x] Test `StrictRenjaArchiveGuard` menolak arsip RENJA yang memiliki riwayat Revisi POK atau realisasi, termasuk saat serapan kembali `0.00`.

---

### Fase 4 — Dimensi 3 (Notulen → Lembar Pleno → Keputusan Pleno) & Bukti Privat
**Deliverables Implementasi:**
- [x] CRUD Notulen (`Features/Pleno/`) dengan penguncian Edit & *SoftDeletes* jika sudah berstatus `MASUK PLENO`.
- [x] `RatifyLembarPlenoAction` (khusus `Master`), CRUD & Edit Instruksi Pleno (khusus `Master`), `ReopenKeputusanPlenoAction` (`Master` mengubah `SELESAI -> PROSES`), dan pelaporan tindak lanjut oleh `pelaksana_id` (mendukung semua akun aktif) / `Master`.
- [x] `UploadBuktiPlenoAction` + `LocalPrivateBuktiStorage` (`PrivateBuktiStorageInterface`): maks 10 MB, cek MIME nyata `finfo` (PDF/JPG/PNG), tolak SVG/HTML/double extension, simpan UUID di `storage/app/private/bukti_pleno/{ta}/`, stream privat via `GET /api/v1/pleno/{id}/bukti` (`nosniff`).
- [x] Frontend Dimensi 3: Tab 5 Notulen & Lembar Pleno + Tab 6 Keputusan Pleno (`Features/Pleno/`, `useNotulen.ts`, `useKeputusanPleno.ts`) terhubung di Workspace 8 Tab, Dark Mode & Mode Paparan aman; tombol ekspor `.DOC` nonaktif hingga Fase 5.

**Checklist Test Wajib Fase 4:**
- [x] Test `Admin` ditolak (403) saat mencoba mempromosikan Notulen (`RatifyLembarPlenoAction`), membuat/mengedit/menghapus `keputusan_pleno`, atau melakukan `reopen`.
- [x] Test Notulen berstatus `MASUK PLENO` menolak edit & arsip (`422`), dan Keputusan Pleno berstatus `SELESAI` atau memiliki `lampiran_bukti` menolak arsip (`422`).
- [x] Test `User` hanya bisa melaporkan tindak lanjut & mengunggah/mengunduh `lampiran_bukti` untuk tugas dengan `pelaksana_id === auth->id` saat status != `SELESAI`, dan tidak bisa mengedit ulang sampai `Master` menjalankan `reopen`.
- [x] Test upload bukti menolak SVG/PHP spoofed JPG dan akses statis HTTP ke `/storage/` / `/uploads/` gagal `404/403`.

---

### Fase 5 — Verifikasi QR Publik (`/verifikasi`), Ekspor `.DOC`, Backup/Restore `.ZIP`, & Kesiapan Deploy
**Deliverables Implementasi:**
- [x] `IssueReportQrAction`, `RevokeReportQrAction`, `BaconQrRenderer`, & `[OCP]` Builders (`Infrastructure/Qr/Builders/*` untuk 4 `ReportType`: `renja_rekap`, `anggaran_ringkasan`, `lembar_pleno`, `berita_acara_pleno`).
- [x] `LembarPlenoDocGenerator` & `BeritaAcaraDocGenerator` (`Infrastructure/Documents/`) + endpoint `/api/v1/notulen/export-doc` & `/api/v1/pleno/export-doc` menyematkan QR PNG *inline* (mendukung filter nomor atau seluruh TA).
- [x] Halaman publik Inertia `Pages/Public/VerifyReport.vue` (`/verifikasi` & `/verifikasi.html`, `throttle:public-verification` 30 req/menit/IP, `X-Robots-Tag: noindex, nofollow`) membaca eksklusif `?code=`.
- [x] `ExportBackupZipAction` & `RestoreBackupZipAction` + `ZipSecurityInspector` (anti Zip-Slip, symlink, zip-bomb, SHA-256, staging swap, konfirmasi Password + TOTP `Master`, pemetaan `pelaksana_id` by `email`, resolusi bentrok `Admin`, pelestarian `audit_logs` & `report_verifications`).
- [x] Pengemasan deploy Shared Hosting (`.htaccess`, `.user.ini.example`, panduan `DocumentRoot` / `public_html` di `docs/DEPLOYMENT_SHARED_HOSTING.md`) & uji akhir build desktop/mobile.

**Checklist Test Wajib Fase 5:**
- [x] Test `User` ditolak (403) menerbitkan token QR; `Admin` ditolak (403) mencabut token QR (`revoked_at`); `Master` dapat menerbitkan & mencabut.
- [x] Test `/verifikasi` menampilkan payload snapshot sah dari DB meski parameter query lain dimanipulasi, menampilkan status `DICABUT` pasca-revoke, bebas kebocoran nama staf/isi pleno/lampiran, dan terkena `429` sesudah 30 req/menit.
- [x] Test `/api/v1/notulen/export-doc` & `/api/v1/pleno/export-doc` mengembalikan file Word `.DOC` berisi QR PNG *inline* (`data:image/png;base64,...`).
- [x] Test `ExportBackupZipAction` bebas `password` / `two_factor_*` / `audit_logs`, dan `RestoreBackupZipAction` menolak `Admin` (403), mewajibkan Password + TOTP `Master`, menolak Zip Slip / SHA-256 palsu, memulihkan full domain + lampiran, menonaktifkan bentrok `Admin`, dan menjaga `audit_logs` + `report_verifications` utuh.
- [x] Uji final: `php artisan test` hijau 100% (83/83), `vue-tsc --noEmit` & `npm run build` hijau tanpa CDN eksternal, CSP tanpa `unsafe-eval`, dan audit bukti 8 Acceptance Criteria pada `docs/GO_LIVE_AUDIT.md` (inspeksi visual desktop/mobile direkomendasikan sebagai smoke-test rilis).

---

## 3. Matriks Kelulusan Acceptance Criteria ([PRD.md](PRD.md))

| ID | Kriteria Go-Live | Fase Verifikasi | Status |
| :--- | :--- | :---: | :---: |
| **AC-01** | Instalasi bersih SQLite + bootstrap Master + paksa ganti sandi & 2FA TOTP | Fase 1 | [x] |
| **AC-02** | Sinkronisasi data 4 Dimensi lintas perangkat tanpa `localStorage` bisnis/simulasi | Fase 2–4 | [x] |
| **AC-03** | Penegakan DB `idx_users_single_active_admin`, RBAC Policy, kunci pagu, `SoftDeletes`, & `reopen` | Fase 1–4 | [x] |
| **AC-04** | Kurva-S dinamis `rpd_targets` + `realisasi_logs` + rollback Excel duplikat | Fase 3 | [x] |
| **AC-05** | Storage `lampiran_bukti` privat di luar `public/` + stream berotorisasi | Fase 4 | [x] |
| **AC-06** | Backup `.ZIP` bebas kredensial + Restore `.ZIP` atomik Password+TOTP | Fase 5 | [x] |
| **AC-07** | QR cetak web & `.DOC` PNG tervalidasi anti-tampering di `/verifikasi` | Fase 5 | [x] |
| **AC-08** | `vue-tsc` + `npm run build` bebas CDN + uji visual/a11y UI v4 desktop & mobile | Fase 1–5 | [x] |

> Bukti pemetaan tes & implementasi per kriteria: `docs/GO_LIVE_AUDIT.md`.
