# Arsitektur Sistem, Peta Folder SOLID, & Skema Database SEKATA (`ARCHITECTURE.md`)

**Tanggal:** 2026-12-01  
**Proyek:** SEKATA — Bawaslu Kabupaten Bojonegoro  
**Dokumen Terkait:** [Aturan Agen (`AGENTS.md`)](../AGENTS.md) · [Kebutuhan Bisnis (`PRD.md`)](PRD.md) · [Papan Eksekusi (`SPEC.md`)](SPEC.md) · [Kontrak API (`API_SPEC.md`)](API_SPEC.md) · [Sistem Desain UI (`DESIGN.md`)](DESIGN.md)

---

## 1. Gambaran Arsitektur Lapisan & Peta Folder SOLID

SEKATA menerapkan arsitektur monolith modular **Laravel (PHP ≥ 8.2) + Inertia.js (CSR) + Vue 3 + TypeScript + `shadcn-vue`** dengan database **SQLite terisolasi**. Seluruh lapisan disusun mengikuti prinsip **SOLID** agar logika bisnis tidak bercampur ke dalam Controller ataupun komponen UI:

```mermaid
flowchart TB
    VuePages["resources/js/Pages/* (Inertia Entry Tipis)"] --> Layout["resources/js/Components/layout/* (8 Tab Shell)"]
    VuePages --> Features["resources/js/Features/* (Domain Modules)"]
    Features --> UI["resources/js/Components/ui/* (shadcn-vue Murni)"]
    Features --> Comp["resources/js/Composables/*.ts (API Client, Kurva-S, Idle Guard)"]
    Comp --> Controllers["app/Http/Controllers/{Web,Api/V1} (Tipis: Request + Policy)"]
    Controllers --> Actions["app/Actions/* (1 Kelas = 1 Aksi Bisnis)"]
    Actions --> DTO["app/Data/* (Readonly DTO PHP 8.2)"]
    Actions --> Enums["app/Enums/* (Backed Enums)"]
    Actions --> Contracts["app/Contracts/* (Interfaces ISP/DIP)"]
    Contracts -.->|"Binding AppServiceProvider"| Infra["app/Infrastructure/* (SQLite, Docs, QR, Storage)"]
    Actions --> Models["app/Models/* (Eloquent Murni)"]
```

### 1.1 Peta Direktori Backend (`app/`)
```text
app/
├── Actions/                       # [SRP] 1 Kelas = 1 Aksi Bisnis (dipakai Inertia & /api/v1/*)
│   ├── Auth/
│   │   ├── RotatePasswordAction.php
│   │   ├── VerifyTotpChallengeAction.php
│   │   └── ResetUserSecurityAction.php
│   ├── Anggaran/
│   │   ├── ExecuteRevisiPokAction.php
│   │   ├── RecordRealisasiAction.php
│   │   ├── CalculateKurvaSAction.php
│   │   └── ImportRenjaExcelAction.php
│   ├── Pleno/
│   │   ├── RatifyLembarPlenoAction.php
│   │   ├── ReopenKeputusanPlenoAction.php
│   │   └── UploadBuktiPlenoAction.php
│   ├── Verification/
│   │   ├── IssueReportQrAction.php
│   │   └── RevokeReportQrAction.php
│   ├── Backup/
│   │   ├── ExportBackupZipAction.php
│   │   └── RestoreBackupZipAction.php
│   └── Domain/                    # Action CRUD & SoftDeletes standar (ProgramKerja, Renja, Notulen, Users, TahunAnggaran, AuditLog)
├── Contracts/                     # [ISP & DIP] Kontrak di batas infrastruktur & strategi
│   ├── TransactionRunnerInterface.php
│   ├── PrivateBuktiStorageInterface.php
│   ├── QrRendererInterface.php
│   ├── ReportPayloadBuilderInterface.php
│   ├── BackupExporterInterface.php
│   └── BackupRestorerInterface.php
├── Data/                          # Readonly DTO (PHP 8.2) antar-layer
│   ├── Anggaran/
│   │   ├── RevisiPokData.php
│   │   └── KurvaSPointData.php
│   └── Backup/
│       └── BackupManifestData.php
├── Enums/                         # PHP 8.2 Backed Enums (pengganti ENUM/YEAR MySQL)
│   ├── UserRole.php
│   ├── TahunAnggaranStatus.php
│   ├── TahapPencairan.php
│   ├── StatusPleno.php
│   ├── ReportType.php
│   ├── ProgramStatus.php
│   ├── KelompokAnggaran.php
│   ├── RenjaStatus.php
│   └── StatusLembar.php
├── Http/
│   ├── Controllers/
│   │   ├── Web/                   # Controller tipis Inertia (Auth, 8 Tab Shell, /verifikasi)
│   │   └── Api/V1/                # Controller tipis JSON /api/v1/* & binary/.DOC stream
│   ├── Middleware/                # SecurityHeaders, EnsureUserIsActive, EnsurePasswordChanged, EnsureTwoFactorVerified, HandleInertiaRequests
│   ├── Requests/                  # FormRequest validasi ketat (pagu terkunci, MIME, RPD monoton)
│   └── Resources/                 # Transformasi output JSON terstruktur (API Resources)
├── Infrastructure/                # [LSP & DIP] Implementasi konkret yang di-bind di AppServiceProvider
│   ├── Database/
│   │   ├── SqliteImmediateTransactionRunner.php
│   │   └── SqlitePragmaConfigurator.php
│   ├── Documents/
│   │   ├── LembarPlenoDocGenerator.php
│   │   └── BeritaAcaraDocGenerator.php
│   ├── Qr/
│   │   ├── BaconQrRenderer.php
│   │   └── Builders/              # [OCP] Builder payload /verifikasi per ReportType
│   └── Storage/
│       ├── LocalPrivateBuktiStorage.php
│       ├── ZipArchiveBackupExporter.php
│       ├── ZipArchiveBackupRestorer.php
│       └── ZipSecurityInspector.php   # Cek Zip Slip, symlink, zip-bomb, SHA-256
├── Models/                        # Eloquent murni (relasi, casts Enum, SoftDeletes, scopes)
├── Policies/                      # Matriks RBAC Master / Admin / User
└── Console/Commands/              # sekata:bootstrap-master, sekata:check-sqlite, sekata:reset-2fa
```

### 1.2 Peta Direktori Frontend (`resources/js/`)
```text
resources/js/
├── app.ts                         # Entrypoint Inertia (@inertiajs/vue3 + TypeScript + font lokal)
├── Components/
│   ├── ui/                        # Primitif shadcn-vue murni (TANPA logika bisnis / API call)
│   └── layout/                    # Sidebar 8 Tab, Topbar, DarkModeToggle, IdleWarningDialog
├── Composables/                   # [SRP Frontend] Logika stateful & pemanggilan /api/v1/*
│   ├── useApiClient.ts            # Wrapper fetch/axios stateful + CSRF + handling 401/403/419/422/429
│   ├── useKurvaS.ts               # State & instansiasi Chart.js Kurva-S
│   └── useIdleSessionGuard.ts     # Pengawas sesi idle 60 menit & IdleWarningDialog
├── Features/                      # Modul UI terisolasi per domain (Form, Modal, Table spesifik tab)
│   ├── ProgramKerja/
│   ├── Renja/
│   ├── Anggaran/
│   ├── Pleno/
│   └── Backup/
├── Pages/                         # Halaman entry Inertia tipis (merakit layout + Features)
│   ├── Auth/                      # Login.vue, ChangePassword.vue, TwoFactorSetup.vue, TwoFactorChallenge.vue
│   ├── Dashboard/                 # Index.vue (8 Tab Workspace UI v4)
│   └── Public/                    # Verifikasi.vue (/verifikasi)
└── vendor/
    └── xlsx.full.min.js           # SheetJS v0.20.2 lokal (tanpa CDN runtime)
```

### 1.3 Binding Dependency Injection (`AppServiceProvider`)

| Kontrak (`App\Contracts\*`) | Implementasi Produksi (`App\Infrastructure\*`) | Tujuan Desain (`DIP / OCP / LSP`) |
| :--- | :--- | :--- |
| `TransactionRunnerInterface` | `Database\SqliteImmediateTransactionRunner` | Menjamin transaksi tulis `BEGIN IMMEDIATE` pada SQLite; siap ditukar ke runner MySQL/PostgreSQL saat migrasi VPS. |
| `PrivateBuktiStorageInterface` | `Storage\LocalPrivateBuktiStorage` | Mengisolasi disk privat `storage/app/private/bukti_pleno/` dari logika `UploadBuktiPlenoAction`. |
| `QrRendererInterface` | `Qr\BaconQrRenderer` | Render QR SVG (setup 2FA) dan QR PNG *inline* (cetak & `.DOC`) tanpa menggandeng pustaka pihak ketiga langsung di Action. |
| `ReportPayloadBuilderInterface` | Tagged builders di `Qr\Builders\*` | `[OCP]` Menambah atau mengubah snapshot per `ReportType` tanpa mengubah `IssueReportQrAction`. |
| `BackupExporterInterface` & `BackupRestorerInterface` | `Storage\ZipArchiveBackupExporter` & `ZipArchiveBackupRestorer` | Mengisolasi manipulasi `ZipArchive`, validasi `ZipSecurityInspector`, & folder staging dari `ExportBackupZipAction` / `RestoreBackupZipAction`. |

---

## 2. Strategi Mesin Database SQLite di Shared Hosting

Basis data produksi menggunakan **SQLite tunggal terisolasi** (`storage/app/private/database/sekata.sqlite`) agar seluruh relasi foreign key (`users` ↔ `keputusan_pleno`, `realisasi_logs`, `audit_logs`, `report_verifications`), transaksi atomik, dan fitur Restore `.ZIP` tetap utuh sekaligus ringkas.

### Pengaman Wajib SQLite
1. **Isolasi Lokasi File:** File `.sqlite` (beserta `-wal` dan `-shm`) disimpan di `storage/app/private/database/` — **mutlak di luar folder `public/` / `public_html/`** serta dilindungi aturan `.htaccess`.
2. **Konfigurasi Pragma per Koneksi (`config/database.php` & `App\Infrastructure\Database\SqlitePragmaConfigurator`):**
   - `PRAGMA foreign_keys = ON;`
   - `PRAGMA busy_timeout = 5000;`
   - `PRAGMA journal_mode = {env('DB_SQLITE_JOURNAL_MODE', 'WAL')};`
   - `PRAGMA synchronous = NORMAL;` (saat `WAL` aktif).
   - **Fallback Shared Hosting NFS/Ceph:** Jika penyimpanan host memicu galat I/O pada `-wal`/`-shm`, `DB_SQLITE_JOURNAL_MODE` dialihkan ke `DELETE` via `.env` dan diuji memakai `php artisan sekata:check-sqlite`.
3. **Pemisahan Beban Kunci Tulis:**
   - `CACHE_STORE=file` (`storage/framework/cache/`) agar *rate limiter* login/2FA/verifikasi tidak berebut *write lock* dengan `sekata.sqlite`.
   - `SESSION_DRIVER=database` tetap di tabel `sessions` pada `sekata.sqlite` untuk invalidasi sesi instan dan *Keluar dari Semua Perangkat Lain*.
4. **Pengganti `lockForUpdate()` & Presisi Keuangan:**
   - Karena SQLite mengabaikan `SELECT ... FOR UPDATE`, operasi tulis kritis (`ExecuteRevisiPokAction`, `RecordRealisasiAction`, `ImportRenjaExcelAction`, `RatifyLembarPlenoAction`, `RestoreBackupZipAction`, dan perubahan peran `Admin`/`Master`) wajib melewati `TransactionRunnerInterface` (`SqliteImmediateTransactionRunner` dengan `BEGIN IMMEDIATE`).
   - Perhitungan uang `pagu` / `serapan` memakai tipe `decimal(15,2)` dan aritmetika PHP **`bcmath`** di `app/Actions/Anggaran/` (dilarang `float`).

---

## 3. Diagram Relasi Entitas (*ERD*)

```mermaid
erDiagram
    TAHUN_ANGGARANS ||--o{ PROGRAM_KERJA : "mengelompokkan"
    TAHUN_ANGGARANS ||--o{ RENJA_KEGIATAN : "mengelompokkan"
    TAHUN_ANGGARANS ||--o{ RPD_TARGETS : "memiliki 12 bulan"
    TAHUN_ANGGARANS ||--o{ NOTULEN_LEMBAR_PLENO : "mengelompokkan"
    TAHUN_ANGGARANS ||--o{ KEPUTUSAN_PLENO : "mengelompokkan"
    TAHUN_ANGGARANS ||--o{ REPORT_VERIFICATIONS : "menerbitkan QR"

    USERS ||--o{ KEPUTUSAN_PLENO : "ditugaskan (pelaksana_id)"
    USERS ||--o{ AUDIT_LOGS : "pelaku (user_id)"
    USERS ||--o{ REPORT_VERIFICATIONS : "menerbitkan / mencabut"
    USERS ||--o{ REALISASI_LOGS : "mencatat (created_by)"
    USERS ||--o{ RPD_TARGETS : "mengubah (updated_by)"

    PROGRAM_KERJA ||--o{ RENJA_KEGIATAN : "membawahi (program_id)"
    RENJA_KEGIATAN ||--o{ REVISI_PAGU_LOGS : "riwayat revisi POK"
    RENJA_KEGIATAN ||--o{ REALISASI_LOGS : "riwayat realisasi Kurva-S"
    NOTULEN_LEMBAR_PLENO ||--o| KEPUTUSAN_PLENO : "disahkan menjadi (notulen_id)"
```

---

## 4. Peta Portabilitas Skema (`database/schema.sql` → SQLite + Backed Enums)

- Tipe MySQL **`ENUM(...)`** di [database/schema.sql](../database/schema.sql) dikonversi menjadi kolom `string` terindeks + validasi **PHP 8.2 Backed Enums** pada Model & FormRequest (`UserRole`, `TahunAnggaranStatus`, `TahapPencairan`, `StatusPleno`, `ReportType`, serta enum domain pelengkap `ProgramStatus`, `KelompokAnggaran`, `RenjaStatus`, `StatusLembar`).
- Tipe MySQL **`YEAR`** dikonversi menjadi `unsignedSmallInteger` (`2025`, `2026`, `2027`, dst.).
- Tabel domain utama dilengkapi kolom `deleted_at` (*SoftDeletes*) dengan *partial unique index* `WHERE deleted_at IS NULL` pada kode unik bisnis (`kode_program`, `kode_kegiatan`, `kode_butir`, `kode_pleno`) agar kode dari data arsip masih dapat digunakan kembali.

---

## 5. Spesifikasi Tabel & Indeks (14 Tabel Produksi)

### 5.1 `tahun_anggarans`
| Kolom | Tipe | Aturan & Keterangan |
| :--- | :--- | :--- |
| `id` | `increments` / PK | Primary key. |
| `tahun` | `unsignedSmallInteger` (UNIQUE) | Tahun numerik (`2025`, `2026`, `2027`, dst.). |
| `label` | `string(60)` | Label tampilan (mis. `2026`, `2025 (Arsip)`). |
| `status` | `string(20)` | Cast `TahunAnggaranStatus`: `AKTIF` \| `ARSIP` \| `RENCANA`. TA `ARSIP` tetap editable oleh `Master`/`Admin`. |
| `created_by` | `foreignId -> users.id` (nullable, `nullOnDelete`) | Pembuat TA. |
| `created_at`, `updated_at` | `timestamps` | Timestamps standar. |

### 5.2 `users`
| Kolom | Tipe | Aturan & Keterangan |
| :--- | :--- | :--- |
| `id` | `increments` / PK | Primary key. |
| `nip` | `string(30)` (nullable) | NIP pegawai. |
| `nama_lengkap` | `string(120)` | Nama lengkap tanpa kolom divisi. |
| `jabatan` | `string(120)` | Default `'Staf Pelaksana'`. |
| `email` | `string(120)` (UNIQUE) | Kredensial login & kunci pemetaan saat Restore `.ZIP`. |
| `password` | `string(255)` | Hash Bcrypt/Argon2id (tanpa `remember_token`). |
| `role` | `string(20)` | Cast `UserRole`: `Master` \| `Admin` \| `User`. |
| `is_active` | `boolean` | Default `true`. |
| `last_login` | `datetime` (nullable) | Timestamp login berhasil terakhir sesudah lolos 2FA. |
| `two_factor_secret` | `text` (nullable, encrypted cast) | Secret TOTP Base32 terenkripsi `Crypt`. |
| `two_factor_recovery_codes` | `text` (nullable, encrypted cast) | JSON 8 recovery codes terenkripsi/terhash sekali pakai. |
| `two_factor_confirmed_at` | `timestamp` (nullable) | Waktu konfirmasi enrollment 2FA. |
| `last_totp_step` | `unsignedBigInteger` (nullable) | Time-step TOTP terakhir untuk anti-replay 30 detik. |
| `must_change_password` | `boolean` | Default `true` pada akun baru / `reset-security`. |
| `password_changed_at` | `timestamp` (nullable) | Waktu rotasi sandi terakhir. |
| `failed_login_attempts` | `unsignedSmallInteger` | Default `0`. |
| `locked_until` | `timestamp` (nullable) | Batas waktu kunci sementara. |
| `created_at`, `updated_at` | `timestamps` | Timestamps standar. |

```sql
CREATE UNIQUE INDEX idx_users_single_active_admin
ON users (role)
WHERE role = 'Admin' AND is_active = 1;
```

### 5.3 `program_kerja`
- `id`, `tahun_anggaran` (`unsignedSmallInteger` terindeks), `kode_program` (`string(30)`, partial unique `WHERE deleted_at IS NULL`), `nama_program` (`string(255)`), `penanggung_jawab` (`string(120)`), `target_output` (`string(255)`), `capaian_persen` (`unsignedTinyInteger` `0..100`), `status_program` (`ProgramStatus`: `PERENCANAAN|BERJALAN|TERCAPAI|PERLU ATENSI`), `keterangan` (`text` nullable), `created_at`, `updated_at`, **`deleted_at`**.

### 5.4 `renja_kegiatan`
- `id`, `tahun_anggaran` (`unsignedSmallInteger`), `program_id` (`foreignId -> program_kerja.id` nullable, `nullOnDelete`), `kode_kegiatan` (`string(30)`, partial unique `WHERE deleted_at IS NULL`), `nama_kegiatan` (`string(255)`), `kelompok_anggaran` (`KelompokAnggaran`: `Operasional|Non-Operasional`), `tipe_kegiatan` (`string(100)`), `tanggal_kegiatan` (`date` nullable), `pagu_semula` (`decimal(15,2)`), `pagu` (`decimal(15,2)`), `serapan` (`decimal(15,2)`), `tahap_pencairan` (`TahapPencairan`: `Belum Diajukan|Pengajuan SPJ|Verifikasi BPP|Terbit SPM|Cair SP2D`), `status_kegiatan` (`RenjaStatus`: `BERJALAN|TERLAKSANA DAN TERSERAP|TERLAKSANA BELUM TERSERAP|BELUM TERLAKSANA|POTENSI GESER`), `created_at`, `updated_at`, **`deleted_at`**.

### 5.5 `revisi_pagu_logs`
- `id`, `renja_id` (`foreignId -> renja_kegiatan.id`), `nomor_revisi` (`string(80)`), `pagu_sebelum` (`decimal(15,2)`), `pagu_sesudah` (`decimal(15,2)`), `keterangan` (`text`), `created_by` (`foreignId -> users.id` nullable), `created_at`, `updated_at`.

### 5.6 `rpd_targets`
- `id`, `tahun_anggaran` (`unsignedSmallInteger`), `bulan` (`unsignedTinyInteger` `1..12`), `target_kumulatif_persen` (`decimal(5,2)` `0..100`), `updated_by` (`foreignId -> users.id` nullable), `created_at`, `updated_at`.
- **Indeks Unik:** `UNIQUE (tahun_anggaran, bulan)`. Nilai wajib monoton naik.

### 5.7 `realisasi_logs`
- `id`, `renja_id` (`foreignId -> renja_kegiatan.id`), `tanggal_realisasi` (`date`), `serapan_sebelum` (`decimal(15,2)`), `serapan_sesudah` (`decimal(15,2)`), `selisih_realisasi` (`decimal(15,2)` — mendukung nilai negatif untuk koreksi turun), `tahap_pencairan` (`TahapPencairan`), `catatan` (`text` nullable), `created_by` (`foreignId -> users.id` nullable), `created_at`, `updated_at`.
- **Indeks:** `(renja_id, tanggal_realisasi)` dan `(tanggal_realisasi)`.

### 5.8 `notulen_lembar_pleno`
- `id`, `tahun_anggaran` (`unsignedSmallInteger`), `kode_butir` (`string(30)`, partial unique `WHERE deleted_at IS NULL`), `nomor_lembar` (`string(80)`), `tanggal_catat` (`date`), `pengusul_nama` (`string(120)`), `jabatan_pengusul` (`string(120)`), `pokok_bahasan` (`string(255)`), `catatan_notulen` (`text`), `status_lembar` (`StatusLembar`: `DICATAT NOTULEN|TERHIMPUN LEMBAR PLENO|MASUK PLENO`), `created_by` (`foreignId -> users.id` nullable), `created_at`, `updated_at`, **`deleted_at`**.

### 5.9 `keputusan_pleno`
- `id`, `kode_pleno` (`string(30)`, partial unique `WHERE deleted_at IS NULL`), `tahun_anggaran` (`unsignedSmallInteger`), `notulen_id` (`foreignId -> notulen_lembar_pleno.id` nullable, `nullOnDelete`), `asal_usulan` (`string(160)` nullable), `nomor_sidang` (`string(80)`), `tanggal_rapat` (`date`), `isi_keputusan` (`text`), `pelaksana_id` (`foreignId -> users.id`, **NOT NULL**, `restrictOnDelete`), `tenggat_waktu` (`date`), `status_tindak_lanjut` (`StatusPleno`: `BELUM SELESAI|PROSES|SELESAI`), `lampiran_bukti` (`string(255)` nullable — path privat `bukti_pleno/{ta}/{uuid}.{ext}`), `lampiran_original_name` (`string(255)` nullable), `lampiran_mime` (`string(80)` nullable), `catatan_penyelesaian` (`text` nullable), `created_by` (`foreignId -> users.id` nullable), `created_at`, `updated_at`, **`deleted_at`**.

### 5.10 `audit_logs` (*Append-Only*)
- `id`, `user_id` (`foreignId -> users.id` nullable, `nullOnDelete`), `user_email_snapshot` (`string(120)`), `user_role_snapshot` (`string(20)`), `action` (`string(80)` terindeks), `entity_type` (`string(80)` nullable), `entity_id` (`unsignedBigInteger` nullable), `ip_address` (`string(45)`), `user_agent` (`string(255)` nullable), `old_values` (`json` text nullable, disanitasi), `new_values` (`json` text nullable, disanitasi), `created_at` (`timestamp` terindeks).

### 5.11 `report_verifications`
- `id`, `verification_code` (`string(32)` UNIQUE — `BWS-BJN-<12+ char>`), `tahun_anggaran` (`unsignedSmallInteger`), `report_type` (`ReportType`: `renja_rekap|lembar_pleno|berita_acara_pleno|anggaran_ringkasan`), `summary_snapshot` (`json` text non-sensitif), `payload_sha256` (`char(64)`), `issued_by` (`foreignId -> users.id` nullable, `nullOnDelete`), `issued_at` (`timestamp`), `revoked_at` (`timestamp` nullable), `revoked_by` (`foreignId -> users.id` nullable, `nullOnDelete`), `revoke_reason` (`string(255)` nullable), `created_at`, `updated_at`.

### 5.12–5.14 Tabel Infrastruktur Laravel pada SQLite
- `sessions`: `id`, `user_id` (nullable terindeks), `ip_address`, `user_agent`, `payload`, `last_activity` (terindeks).
- `jobs` & `failed_jobs`: Tabel antrean standar Laravel (`CACHE_STORE` tidak memakai SQLite karena memakai driver `file`).

---

## 6. Guardrails Integritas & Semantik Transaksi Restore `.ZIP`

1. **Penghalang `SoftDeletes` (HTTP 422):**
   - `program_kerja`: ditolak bila punya `renja_kegiatan` aktif (`deleted_at IS NULL`).
   - `renja_kegiatan`: ditolak bila `serapan > 0`, ada log di `revisi_pagu_logs`, atau ada log di `realisasi_logs`.
   - `notulen_lembar_pleno`: ditolak bila `status_lembar === 'MASUK PLENO'`.
   - `keputusan_pleno`: ditolak bila `status_tindak_lanjut === 'SELESAI'` atau `lampiran_bukti !== NULL`.
2. **Transaksi Restore `.ZIP` (`RestoreBackupZipAction` via `BEGIN IMMEDIATE`):**
   - **Tahap 1 — Sinkronisasi `users` by `email` (tanpa menghapus row FK `audit_logs`/`report_verifications`):** akun yang hilang di `data.json` diset `is_active = false` (kecuali `Master` pengoperasi); akun existing mempertahankan kredensialnya, dan bentrok `Admin` aktif kedua dari backup diturunkan (`is_active = false`) agar `idx_users_single_active_admin` terjaga; akun baru dari backup dibuat dengan sandi acak tak terungkap, `is_active = false`, `must_change_password = true`.
   - **Tahap 2 — Hapus penuh tabel domain lama** (anak → induk: `realisasi_logs`, `revisi_pagu_logs`, `keputusan_pleno`, `notulen_lembar_pleno`, `renja_kegiatan`, `program_kerja`, `rpd_targets`, `tahun_anggarans`, termasuk baris soft-deleted).
   - **Tahap 3 — Masukkan data `data.json`** (induk → anak, mapping `pelaksana_id` by `email` & salin file terverifikasi dari direktori *staging*).
   - **Tahap 4 — Pertahankan `audit_logs` (*append-only* + entri `backup.restore`) dan `report_verifications` historis**.

---

## 7. Portabilitas Migrasi ke VPS (MySQL / PostgreSQL)

Karena query logika domain memakai Query Builder/Eloquent standar serta hanya dua konstruksi indeks khusus SQLite (`idx_users_single_active_admin` dan `WHERE deleted_at IS NULL` yang pada migrasi dapat bercabang bersih via `DB::getDriverName()`), pemindahan dari SQLite ke MySQL 8.0+ / PostgreSQL pada fase VPS + Cloudflare Zero Trust cukup dilakukan lewat konfigurasi `.env` tanpa menulis ulang `Actions`, `Controllers`, maupun komponen Vue.
