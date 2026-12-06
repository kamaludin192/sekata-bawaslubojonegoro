# Spesifikasi API & Layanan Backend SEKATA (`API_SPEC.md`)

**Tanggal:** 2026-12-01  
**Proyek:** SEKATA — Bawaslu Kabupaten Bojonegoro  
**Dokumen Terkait:** [Aturan Agen (`AGENTS.md`)](../AGENTS.md) · [Kebutuhan Bisnis (`PRD.md`)](PRD.md) · [Papan Eksekusi (`SPEC.md`)](SPEC.md) · [Arsitektur & DB (`ARCHITECTURE.md`)](ARCHITECTURE.md) · [Sistem Desain UI (`DESIGN.md`)](DESIGN.md)

---

## 1. Model Autentikasi Hybrid & Konvensi Protokol

Seluruh pertukaran data internal berjalan dalam satu origin menggunakan **sesi cookie stateful Laravel** (`web` / Sanctum `EnsureFrontendRequestsAreStateful`, cookie `HttpOnly`, `Secure`, `SameSite=Lax`, terenkripsi di tabel SQLite `sessions`) dan proteksi **CSRF** via header `X-XSRF-TOKEN`. Tidak ada Bearer token atau penyimpanan kredensial di `localStorage` klien.

- **Prasyarat PHP Shared Hosting:** ≥ 8.2 dengan `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `bcmath`, `zip` (`ZipArchive`), `gd`.
- **Pensiun Berkas Lama:** `index.html`, `login.html`, `verifikasi.html`, `backend/`, dan folder publik `uploads/` dihapus sesudah portasi; semua permintaan dilayani lewat `public/index.php`.

### Alur Gerbang Keamanan Bertahap (`auth` → `EnsureUserIsActive` → `EnsurePasswordChanged` → `EnsureTwoFactorVerified`)

```mermaid
sequenceDiagram
    actor U as "Personel Internal"
    participant L as "Laravel Web / Auth"
    participant DB as "SQLite (users & sessions)"
    participant F as "File Cache (RateLimiter)"

    U->>L: "POST /login (email, password, CSRF)"
    L->>F: "Cek RateLimit (maks 5 gagal / 15m per email+IP)"
    L->>DB: "Verifikasi password & is_active=true & locked_until"
    alt "must_change_password = true"
        L-->>U: "Redirect paksa -> /password/change (RotatePasswordAction)"
        U->>L: "POST /password/change (min 12 kar, unik)"
    end
    alt "two_factor_confirmed_at = null"
        L-->>U: "Redirect paksa -> /2fa/setup (QR TOTP SVG lokal BaconQrRenderer)"
        U->>L: "POST /2fa/setup/confirm (kode 6 digit pertama)"
        L-->>U: "Tampilkan 8 Recovery Codes sekali pakai"
    else "2FA sudah aktif"
        L-->>U: "Redirect -> /2fa/challenge (VerifyTotpChallengeAction)"
        U->>L: "POST /2fa/challenge (TOTP +-30s anti-replay / Recovery Code)"
    end
    L->>DB: "Regenerasi ID sesi, tandai 2fa.verified pada session"
    L-->>U: "Akses penuh / (Inertia) & /api/v1/* aktif"
```

---

## 2. Standar Amplop Respons JSON & Kode Error HTTP

Seluruh endpoint JSON `/api/v1/*` mengembalikan `Content-Type: application/json` melalui **Laravel API Resources**:

### 2.1 Format Sukses
```json
{
  "message": "Operasi berhasil.",
  "data": { },
  "meta": {
    "tahun_anggaran": 2026
  }
}
```
*(Kunci `message` dan `meta` opsional sesuai endpoint; payload utama selalu terbungkus dalam `data`.)*

### 2.2 Tabel Status Error & Handling Frontend (`useApiClient.ts`)

| HTTP Status | Kode / Makna | Contoh Struktur Payload JSON | Perilaku di Backend & `useApiClient.ts` |
| :---: | :--- | :--- | :--- |
| **`401`** | Unauthenticated / Sesi Idle Berakhir (60 menit) | `{"message":"Sesi telah berakhir. Silakan masuk kembali."}` | Redirect paksa ke `/login`. |
| **`403`** | Forbidden (`Policy` / belum lolos `password.changed` / `2fa.verified` / akun nonaktif) | `{"message":"Anda tidak memiliki wewenang untuk aksi ini.","code":"POLICY_DENIED"}` | Jika `code` adalah `PASSWORD_CHANGE_REQUIRED` atau `TWO_FACTOR_REQUIRED`, arahkan ke `/password/change` atau `/2fa/challenge`; selain itu tampilkan toast penolakan. |
| **`419`** | CSRF Token Mismatch / Expired | `{"message":"Token keamanan kedaluwarsa. Muat ulang halaman."}` | Ambil ulang CSRF cookie / reload shell Inertia dengan notifikasi aman. |
| **`422`** | Validation / Business Guard Error (`FormRequest`, kunci `pagu`, `SoftDeletes` guard, duplikat Excel, RPD non-monoton) | `{"message":"Validasi gagal.","errors":{"kode_kegiatan":["Baris 3: Kode RJ-2026-01 sudah terdaftar."]}}` | Petakan `errors` per-field ke form dialog `shadcn-vue` atau daftar kesalahan baris impor Excel. |
| **`429`** | Too Many Requests (Rate limit login, 2FA, atau publik `/verifikasi` 30 req/menit) | `{"message":"Terlalu banyak percobaan. Coba lagi dalam beberapa menit.","retry_after":420}` | Sertakan header `Retry-After`; nonaktifkan sementara tombol aksi dan tampilkan hitung mundur. |
| **`500`** | Kesalahan Server Produksi (`APP_DEBUG=false`) | `{"message":"Terjadi kesalahan sistem internal."}` | Jangan pernah membocorkan stack trace, SQL query, atau path filesystem ke respons produksi. |

---

## 3. Rute Web & Inertia (`routes/web.php`)

| Method & Path | Middleware | Controller & Perilaku |
| :--- | :--- | :--- |
| `GET /verifikasi`<br>`GET /verifikasi.html` | `throttle:30,1`, `SecurityHeaders` (`noindex`) | Publik tanpa login; `/verifikasi.html` dialihkan ke `/verifikasi?code=...`. Membaca eksklusif `?code=` dari `report_verifications` dan merender `Pages/Public/Verifikasi.vue`. |
| `GET /login`, `POST /login` | `guest`, `throttle:login` (`email + IP`) | Halaman `Pages/Auth/Login.vue`. Tanpa registrasi publik dan tanpa *"Remember Me"*. |
| `POST /logout` | `auth` | Menghapus sesi aktif dan regenerasi CSRF token. |
| `GET/POST /password/change` | `auth`, `EnsureUserIsActive` | Gerbang `RotatePasswordAction`; wajib bila `must_change_password = true`. |
| `GET/POST /2fa/setup`, `POST /2fa/setup/confirm` | `auth`, `EnsureUserIsActive`, `EnsurePasswordChanged` | Menghasilkan QR SVG lokal (`BaconQrRenderer`), Base32 manual, dan 8 Recovery Codes sekali pakai. |
| `GET/POST /2fa/challenge` | `auth`, `EnsureUserIsActive`, `EnsurePasswordChanged`, `throttle:2fa` | Memanggil `VerifyTotpChallengeAction` (TOTP ±30s anti-replay atau Recovery Code). |
| `GET /` | `auth`, `EnsureUserIsActive`, `EnsurePasswordChanged`, `EnsureTwoFactorVerified` | Merender `Pages/Dashboard/Index.vue` (8 tab UI v4) + Inertia shared props (`auth.user`, daftar `tahun_anggarans`, izin peran). |

---

## 4. Matriks Otorisasi RBAC (`App\Policies\*`)

| Aksi / Endpoint | `Master` | `Admin` (Maks. 1 Aktif) | `User` |
| :--- | :---: | :---: | :---: |
| `GET /bootstrap`, baca Program, RENJA, Notulen, Pleno | Ya | Ya | Ya (proyeksi user minimal) |
| CRUD & Arsip `ProgramKerja` / `RenjaKegiatan` (`pagu` terkunci di `PUT`) | Ya | Ya | Tidak |
| `Revisi POK`, `Realisasi`, `Target RPD`, `Import/Export XLSX`, kelola `TahunAnggaran` (termasuk `ARSIP`) | Ya | Ya | Tidak |
| CRUD & Arsip `Notulen` (dikunci bila `MASUK PLENO`) | Ya | Ya | Tidak |
| `Ratify` Notulen → Pleno, CRUD/Arsip `KeputusanPleno`, & `Reopen` (`SELESAI -> PROSES`) | Ya | Tidak | Tidak |
| `Tindak Lanjut` & Upload `lampiran_bukti` (selama != `SELESAI`) | Semua | Jika `pelaksana_id === auth->id` | Jika `pelaksana_id === auth->id` |
| Unduh/Stream `lampiran_bukti` privat (`GET /pleno/{id}/bukti`) | Semua | Semua | Jika `pelaksana_id === auth->id` |
| Terbit Token QR (`POST /reports/verifications`), ekspor `.DOC` ber-QR, & lihat Riwayat QR | Ya | Ya | Tidak |
| Cabut Token QR (`POST /reports/verifications/{id}/revoke`) | Ya | Tidak | Tidak |
| Kelola Akun `User` & `reset-security` `User` | Ya | Ya (`role = 'User'` saja) | Tidak |
| Kelola Akun `Admin` (maks 1 aktif) & `Master` (wajib re-auth Master) | Ya (jaga ≥1 `Master` aktif) | Dilarang | Tidak |
| Lihat `audit_logs` | Penuh | Operasional non-sensitif | Tidak |
| Ekspor Backup `.ZIP` | Ya | Ya | Tidak |
| Eksekusi Restore `.ZIP` (konfirmasi Password + TOTP) | Ya | Tidak | Tidak |

---

## 5. Kontrak Lengkap Endpoint JSON `/api/v1/*`

Semua rute berikut berada di bawah prefix `/api/v1` dan dilindungi `web`, `auth`, `EnsureUserIsActive`, `EnsurePasswordChanged`, `EnsureTwoFactorVerified`.

### 5.1 Bootstrap & Tahun Anggaran

#### `GET /api/v1/bootstrap?ta={tahun}`
Memuat data terpadu 1 Tahun Anggaran untuk antarmuka 8 tab.
* **Response `200`:**
  ```json
  {
    "data": {
      "tahun_anggaran": { "tahun": 2026, "label": "2026", "status": "AKTIF" },
      "kpi": {
        "total_pagu": "450000000.00",
        "total_serapan": "185000000.00",
        "serapan_persen": "41.11",
        "program_count": 4,
        "renja_count": 18,
        "potensi_geser_count": 2,
        "pleno_belum_selesai_count": 3
      },
      "kurva_s": [
        { "bulan": 1, "label": "Jan", "target_rpd": "5.00", "aktual_serapan": "4.20" }
      ],
      "programs": [],
      "renja": [],
      "revisi_pagu_logs": [],
      "notulen": [],
      "keputusan_pleno": [],
      "users_lookup": [
        { "id": 3, "nama_lengkap": "Ahmad Fauzi, S.H.", "jabatan": "Staf Pelaksana Pengawasan" }
      ]
    }
  }
  ```
  *(Khusus `Master`/`Admin`, respons juga menyertakan `users` lengkap tanpa hash/secret untuk panel Manajemen Pengguna.)*

#### `POST /api/v1/tahun-anggaran` & `PUT /api/v1/tahun-anggaran/{tahun}`
* **Request JSON (`POST`):** `{ "tahun": 2028, "label": "2028 (Rencana)", "status": "RENCANA" }`
* Otomatis membentuk 12 baris awal `rpd_targets` `[5, 12, 20, 28, 36, 45, 54, 63, 72, 82, 91, 100]`. TA berstatus `ARSIP` tetap dapat diedit oleh `Master`/`Admin` (`audit_logs` mencatat `before`/`after`).

---

### 5.2 Program Kerja, RENJA, Revisi POK, Realisasi, Kurva-S, & Impor Excel

| Method & Path | Request Payload / Query | Response & Guard Kunci |
| :--- | :--- | :--- |
| `GET /api/v1/program-kerja?ta={tahun}` | Query opsional `ta`, `status`, `search` | `200` daftar `ProgramKerjaResource`. |
| `POST /api/v1/program-kerja`<br>`PUT /api/v1/program-kerja/{id}` | `{ "tahun_anggaran": 2026, "kode_program": "PRG-2026-01", "nama_program": "...", "penanggung_jawab": "...", "target_output": "...", "capaian_persen": 60, "status_program": "BERJALAN", "keterangan": null }` | `201` / `200` `ProgramKerjaResource`. |
| `DELETE /api/v1/program-kerja/{id}` | — | Soft-delete; **`422`** jika masih ada `renja_kegiatan` aktif. |
| `GET /api/v1/renja?ta={tahun}` | Query opsional `ta`, `program_id`, `kelompok_anggaran`, `status`, `search` | `200` daftar `RenjaKegiatanResource`. |
| `GET /api/v1/jadwal?ta={tahun}` | Query opsional `ta` | `200` `{ data: { scheduled: [...], unscheduled: [...] } }` terurut kronologis. |
| `GET /api/v1/executive-summary?ta={tahun}` | Query opsional `ta` | `200` payload KPI 4 Dimensi, `kurva_s`, `rpd_targets`, dan distribusi status RENJA hasil `BuildExecutiveSummaryAction`. |
| `GET /api/v1/kurva-s?ta={tahun}` | Query opsional `ta` | `200` daftar `KurvaSPointResource` 12 bulan hasil `CalculateKurvaSAction` (bulan mendatang bernilai `null`). |
| `POST /api/v1/renja` | `{ "tahun_anggaran": 2026, "program_id": 1, "kode_kegiatan": "RJ-2026-01", "nama_kegiatan": "...", "kelompok_anggaran": "Non-Operasional", "tipe_kegiatan": "Rapat Biasa", "tanggal_kegiatan": "2026-05-20", "pagu": "25000000.00", "serapan": "10000000.00", "tahap_pencairan": "Terbit SPM", "status_kegiatan": "BERJALAN" }` | Set `pagu_semula = pagu`; jika `serapan > 0`, otomatis catat log awal ke `realisasi_logs` (`SeedInitialRealisasiAction`). |
| `PUT /api/v1/renja/{id}` | Sama seperti `POST` **tanpa** `pagu`/`pagu_semula`/`serapan` | `pagu` & `pagu_semula` diabaikan/ditolak (`422`) bila dikirim berubah; ubah jadwal `tanggal_kegiatan` didukung penuh. |
| `DELETE /api/v1/renja/{id}` | — | Soft-delete; **`422`** jika `serapan > 0` atau ada log revisi/realisasi. |
| `GET /api/v1/renja/{id}/revisi-pagu`<br>`POST /api/v1/renja/{id}/revisi-pagu` | `{ "nomor_revisi": "POK-REV-02/2026", "pagu_sesudah": "30000000.00", "keterangan": "Penambahan volume pengawasan" }` | `GET` riwayat `RevisiPaguLogResource` (semua peran); `POST` memanggil `ExecuteRevisiPokAction` (`BEGIN IMMEDIATE` + `RevisiPokData`): simpan `revisi_pagu_logs` & update `renja_kegiatan.pagu` (khusus `Master`/`Admin`). |
| `GET /api/v1/renja/{id}/realisasi`<br>`POST /api/v1/renja/{id}/realisasi` | `{ "serapan_sesudah": "15000000.00", "tanggal_realisasi": "2026-11-28", "tahap_pencairan": "Cair SP2D", "catatan": "Termin II cair" }` | `GET` riwayat `RealisasiLogResource`; `POST` memanggil `RecordRealisasiAction`: wajib `tanggal_realisasi <= today` dalam TA terkait; mendukung koreksi turun (`selisih_realisasi < 0`); tolak `422` bila `> pagu` atau `< 0`. Mengembalikan `renja` terbaru + seri `kurva_s` (`CalculateKurvaSAction`). |
| `GET /api/v1/rpd-targets/{tahun}`<br>`PUT /api/v1/rpd-targets/{tahun}` | `{ "targets": [{ "bulan": 1, "target_kumulatif_persen": "5.00" }, ... { "bulan": 12, "target_kumulatif_persen": "100.00" }] }` | Tolak `422` bila panjang != 12 bulan, `< 0`, `> 100`, atau tidak monoton naik (`bulan[i] < bulan[i-1]`). |
| `POST /api/v1/renja/import`<br>`GET /api/v1/renja/export?ta={tahun}` | `multipart/form-data`: `tahun_anggaran` + `file` `.XLSX` (maks 5 MB, cek `finfo`); **atau** JSON `{ "tahun_anggaran": 2026, "rows": [{ "kode_kegiatan": "...", "kode_program": "PRG-2026-01", "nama_kegiatan": "...", "kelompok_anggaran": "Non-Operasional", "tipe_kegiatan": "...", "tanggal_kegiatan": null, "pagu": "18000000.00", "serapan": "0.00", "tahap_pencairan": "Belum Diajukan", "status_kegiatan": "BELUM TERLAKSANA" }] }` | `POST` `ImportRenjaExcelAction` (*insert-only* dalam 1 `BEGIN IMMEDIATE`): bila ada 1 baris gagal (`kode_kegiatan` duplikat atau `kode_program` tidak ada di TA), **rollback total** dan kirim `422` dengan `errors["rows.{idx}"]`. `GET` mengunduh rekap `.XLSX` server-side (khusus `Master`/`Admin`). |

---

### 5.3 Notulen, Lembar Pleno, Keputusan Pleno, `.DOC`, & Bukti Privat

| Method & Path | Request Payload / Query | Response & Guard Kunci |
| :--- | :--- | :--- |
| `POST /api/v1/notulen`<br>`PUT /api/v1/notulen/{id}`<br>`DELETE /api/v1/notulen/{id}` | `{ "tahun_anggaran": 2026, "kode_butir": "NTL-2026-01", "nomor_lembar": "Lembar Pleno #01/2026", "tanggal_catat": "2026-03-10", "pengusul_nama": "...", "jabatan_pengusul": "...", "pokok_bahasan": "...", "catatan_notulen": "..." }` | `PUT`/`DELETE` ditolak `422` jika `status_lembar === 'MASUK PLENO'`. |
| `POST /api/v1/notulen/{id}/promote` | `{ "kode_pleno": "PLN-2026-01", "nomor_sidang": "Pleno Rutin #12/2026", "tanggal_rapat": "2026-03-15", "isi_keputusan": "...", "pelaksana_id": 3, "tenggat_waktu": "2026-04-01" }` | Khusus **`Master`** (`RatifyLembarPlenoAction`). Mengubah `status_lembar -> MASUK PLENO` + membuat baris `keputusan_pleno` atomik. |
| `GET /api/v1/notulen/export-doc` | Query: `?ta=2026&nomor_lembar=...` (opsional) | Khusus **`Master` & `Admin`**. Mengembalikan binary Word `.doc` (`Content-Type: application/msword`) hasil `LembarPlenoDocGenerator` dengan QR PNG *inline* otomatis dari `IssueReportQrAction`. |
| `POST /api/v1/pleno`<br>`PUT /api/v1/pleno/{id}`<br>`DELETE /api/v1/pleno/{id}` | `{ "tahun_anggaran": 2026, "kode_pleno": "...", "nomor_sidang": "...", "tanggal_rapat": "...", "isi_keputusan": "...", "pelaksana_id": 3, "tenggat_waktu": "..." }` | Khusus **`Master`** (`Admin` = `403`). Edit/hapus diblokir `422` bila `SELESAI` atau ada `lampiran_bukti`. |
| `POST /api/v1/pleno/{id}/reopen` | `{ "alasan": "Bukti PDF buram, unggah ulang dokumen bertanda tangan." }` | Khusus **`Master`** (`ReopenKeputusanPlenoAction`). Mengubah `SELESAI -> PROSES` + catat `audit_logs`. |
| `POST /api/v1/pleno/{id}/tindak-lanjut` | `{ "status_tindak_lanjut": "PROSES", "catatan_penyelesaian": "..." }` | `Master` atau `pelaksana_id === auth->id` selama status != `SELESAI`. |
| `POST /api/v1/pleno/{id}/bukti` | `multipart/form-data`: `file` (PDF/JPG/PNG, maks 10 MB, cek `finfo`) | `UploadBuktiPlenoAction` + `LocalPrivateBuktiStorage` (`422` jika SVG/HTML/ekstensi ganda). |
| `GET /api/v1/pleno/{id}/bukti` | `?download=1` (opsional attachment vs inline) | Stream file privat (`X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`) bagi `Master`, `Admin`, atau `pelaksana_id`. |
| `GET /api/v1/pleno/export-doc` | Query: `?ta=2026&nomor_sidang=...` (opsional) | Khusus **`Master` & `Admin`**. Mengembalikan `.doc` hasil `BeritaAcaraDocGenerator` lengkap dengan QR PNG *inline*. |

---

### 5.4 Manajemen Pengguna, Sesi, Audit Log, Verifikasi QR, & Backup `.ZIP`

* **`POST /api/v1/users`** & **`POST /api/v1/users/{id}/reset-security`**:
  * Request `reset-security` terhadap akun `Admin`/`Master` wajib menyertakan `{ "actor_password": "...", "actor_totp_code": "123456" }`.
  * Response `201` / `200`:
    ```json
    {
      "message": "Sandi sementara berhasil dibuat. Salin dan serahkan secara internal.",
      "data": {
        "user": { "id": 5, "email": "staf@bojonegoro.bawaslu.go.id", "role": "User", "is_active": true, "must_change_password": true },
        "temporary_password": "k9#Tm2!vP8qL4xZ7"
      }
    }
    ```
    *(Nilai `temporary_password` **tidak pernah dapat diambil lagi** setelah respons ini.)*
* **`POST /api/v1/sessions/logout-others`**: Request `{ "current_password": "..." }` → menghapus seluruh baris `sessions` milik `user_id` kecuali ID sesi saat ini.
* **`GET /api/v1/audit-logs?ta={tahun}&action={...}&page=1`**: Paginasi `AuditLogResource` (`Master`: semua log termasuk sistem/keamanan; `Admin`: log operasional domain).
* **`POST /api/v1/reports/verifications`** (`Master` & `Admin`):
  * Request: `{ "tahun_anggaran": 2026, "report_type": "renja_rekap", "filter": { "scope_label": "Semua Kegiatan" } }`
  * Response `201`:
    ```json
    {
      "data": {
        "verification_code": "BWS-BJN-9F4K2M8P7Q1X",
        "report_type": "renja_rekap",
        "verify_url": "https://sekata.bojonegoro.bawaslu.go.id/verifikasi?code=BWS-BJN-9F4K2M8P7Q1X",
        "payload_sha256_short": "a3f9c2e1...9b04",
        "issued_at": "2026-12-01T21:30:00+07:00",
        "qr_png_data_uri": "data:image/png;base64,..."
      }
    }
    ```
  * **`summary_snapshot` Non-Sensitif per `ReportType` (`Infrastructure/Qr/Builders/*` [OCP]):**
    * `renja_rekap`: `{ title, scope_label, total_kegiatan, total_pagu, total_serapan, serapan_persen }`
    * `anggaran_ringkasan`: `{ title, total_program, total_kegiatan, total_pagu, total_serapan, serapan_persen, potensi_geser_count }`
    * `lembar_pleno`: `{ title, filter_label, nomor_lembar_list, jumlah_butir }`
    * `berita_acara_pleno`: `{ title, filter_label, nomor_sidang_list, jumlah_keputusan, jumlah_selesai }`
* **`POST /api/v1/reports/verifications/{id}/revoke`** (Khusus `Master`): `{ "revoke_reason": "Terdapat revisi POK setelah cetak." }` → set `revoked_at` & log audit.
* **`GET /api/v1/system/backup`** (`Master` & `Admin`): Mengunduh binary `Backup_SEKATA_Bojonegoro_YYYY-MM-DD.zip` (`manifest.json` + `data.json` tanpa kredensial/`audit_logs` + `files/`).
* **`POST /api/v1/system/restore`** (Khusus `Master`): `multipart/form-data` berisi `backup_zip`, `current_password`, dan `totp_code`. Dijalankan lewat `RestoreBackupZipAction` + `ZipSecurityInspector`.

---

## 6. HTTP Security Headers & Kesiapan Shared Hosting / VPS

- **Security Headers Middleware:**
  - `X-Frame-Options: SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `X-Robots-Tag: noindex, nofollow`
  - `Content-Security-Policy`: `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; frame-ancestors 'self'; object-src 'self' blob:; base-uri 'self'; form-action 'self';`
- **Shared Hosting & CLI:**
  - `DocumentRoot -> public/`, proteksi dotfiles (`.env`, `.git`, `.sqlite`) lewat `.htaccess`, limit unggah `.ZIP` via `.user.ini`, Cron cPanel (`schedule:run`), dan perintah CLI `sekata:bootstrap-master`, `sekata:reset-2fa {email}`, `sekata:check-sqlite`.
- **Migrasi ke VPS / Cloudflare Access:** Cukup menambahkan `TRUSTED_PROXIES` pada konfigurasi lingkungan dan mengaktifkan pagar jaringan tanpa menyentuh endpoint API maupun Actions.
