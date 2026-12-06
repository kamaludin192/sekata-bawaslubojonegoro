# Panduan Deployment SEKATA — Shared Hosting & Portabilitas VPS

Dokumen ini adalah checklist operasional Fase 5D untuk menayangkan SEKATA v1.0
di **shared hosting** (tanpa Node.js di server), sekaligus jalur pindah ke
**VPS + Cloudflare Zero Trust** tanpa mengubah kode aplikasi.

## 1. Prasyarat

| Kebutuhan | Nilai |
| :--- | :--- |
| PHP | ≥ 8.2 dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `xml`, `bcmath`, `zip`, `gd` |
| Komposer | Digunakan lokal/CI untuk `composer install --no-dev --optimize-autoloader` (tidak wajib di server bila `vendor/` ikut diunggah) |
| Node.js | Hanya lokal/CI untuk `npm run build` — **tidak berjalan di server produksi** (Inertia CSR, tanpa SSR) |
| Database | SQLite tunggal di `storage/app/private/database/sekata.sqlite` (di luar webroot) |

## 2. Build Lokalinput lalu Unggah

1. Di workstation/CI:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npx vue-tsc --noEmit
   npm run build
   php artisan test
   ```
2. Unggah **isi proyek** (termasuk `vendor/` hasil build dan `public/build/`)
   ke akun hosting, dengan struktur akhir:
   ```
   ~/sekata/                  <- di atas public_html (proyek penuh)
   ~/sekata/public/           <- DocumentRoot diarahkan ke sini
   ~/public_html -> (symlink/alias ke ~/sekata/public bila provider mewajibkan)
   ```
3. **Arahkan DocumentRoot ke folder `public/`** (menu *Domains / Document Root*
   cPanel atau file `.htaccess` tingkat akun bila fitur document root tidak
   tersedia). Jangan pernah menayangkan folder proyek atau `storage/` langsung.
4. Jangan unggah: `.env` lokal, `node_modules/`, `.git/`, `.runtime/`,
   `storage/app/private/database/sekata.sqlite` dari workstation.

## 3. Konfigurasi Lingkungan Produksi (`.env` server)

Salin `.env.example` menjadi `.env` di server lalu sesuaikan nilai produksi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-resmi

DB_CONNECTION=sqlite
DB_DATABASE=storage/app/private/database/sekata.sqlite
DB_SQLITE_JOURNAL_MODE=WAL

CACHE_STORE=file
SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database

# Kosong di shared hosting langsung. Saat pindah ke VPS + Cloudflare:
TRUSTED_PROXIES=
```

Catatan penting:

- **`CACHE_STORE=file` wajib** agar rate limiter (file) tidak berebut write-lock
  dengan `sekata.sqlite`.
- Mode jurnal `WAL` adalah default. Pada storage **NFS/Ceph** yang memicu galat
  I/O pada berkas `-wal`/`-shm`, alihkan ke `DB_SQLITE_JOURNAL_MODE=DELETE`
  lalu verifikasi dengan `php artisan sekata:check-sqlite`.
- `TRUSTED_PROXIES` hanya diisi saat aplikasi berada di belakang proksi
  tepercaya (VPS + Cloudflare Zero Trust): gunakan rentang CIDR Cloudflare
  yang berlaku, pisahkan dengan koma. Middleware Laravel membaca nilai ini
  otomatis (`bootstrap/app.php`).

## 4. Batas Unggah PHP untuk Restore `.ZIP` (RSK-03)

Restore `.ZIP` dapat berukuran puluhan MB. Naikkan batas melalui salah satu cara:

- **PHP-FPM/CGI:** salin `public/.user.ini.example` menjadi `public/.user.ini`
  (nilai: `upload_max_filesize=64M`, `post_max_size=64M`,
  `max_execution_time=300`, `memory_limit=512M`).
- **mod_php / cPanel:** gunakan *MultiPHP INI Editor* atau arahan `php_value`
  pada `.htaccess` dengan nilai yang sama.

Indikator batas efektif server ditampilkan langsung di UI Tab 8
(*Tautan & Cadangan* → panel Restore) dari endpoint
`GET /api/v1/system/backup/metadata`.

## 5. Izin Direktori & Proteksi Webroot

Pastikan dapat ditulis proses PHP-FPM/Apache:

```
storage/app/private/database/
storage/app/private/bukti_pleno/
storage/app/private/tmp/
storage/app/private/backup-staging/
storage/app/private/backups/
storage/framework/{cache,sessions,views}/
storage/logs/
bootstrap/cache/
```

Proteksi bawaan di repo:

- `public/.htaccess` mengarahkan semua rute ke `public/index.php` dan
  **menolak** dotfiles, `.sqlite`, dan berkas `.log`.
- `storage/app/private/.htaccess` menolak semua akses web ke pohon privat
  (database, bukti, backup) sebagai lapisan kedua bila DocumentRoot salah setel.

## 6. Inisialisasi Pertama Kali

```bash
cd ~/sekata
php artisan key:generate
php artisan migrate --force
php artisan sekata:check-sqlite
php artisan sekata:bootstrap-master
```

- `sekata:bootstrap-master` membuat 3 Tahun Anggaran awal (2025 ARSIP,
  2026 AKTIF, 2027 RENCANA) dan akun **Master** awal. Sandi sementara tampil
  **satu kali** di terminal — catat lalu serahkan secara internal.
- Login pertama wajib mengganti sandi dan mendaftarkan 2FA TOTP
  (gerbang middleware Fase 1).

## 7. Pemeliharaan Terjadwal (Cron cPanel)

Tambahkan Cron Job cPanel (tiap menit):

```cron
* * * * * cd /home/akun/sekata && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal yang terdaftar (`routes/console.php`):

| Perintah | Frekuensi | Fungsi |
| :--- | :--- | :--- |
| `sekata:cleanup-staging` | Tiap jam | Hapus staging restore > 1 jam, folder swap bukti basi, dan arsip backup > 24 jam di `storage/app/private/backups/` |

Sesi database kedaluwarsa dibersihkan otomatis oleh lottery garbage collection
driver sesi Laravel.

## 8. Prosedur Darurat

| Skenario | Perintah |
| :--- | :--- |
| Master kehilangan authenticator + recovery codes | `php artisan sekata:reset-2fa {email}` (hapus secret 2FA + cabut semua sesi; pengguna wajib setup ulang 2FA) |
| SQLite WAL bermasalah di NFS/Ceph | Ubah `DB_SQLITE_JOURNAL_MODE=DELETE` di `.env`, lalu `php artisan sekata:check-sqlite` |
| Diagnostik lingkungan penuh | `php artisan sekata:check-sqlite` |

Selalu ambil **Ekspor Backup `.ZIP`** (Tab 8) sebelum operasi darurat
pemeliharaan basis data.

## 9. Pindah ke VPS + Cloudflare Zero Trust (NFR-05)

Kode aplikasi tidak berubah:

1. Ambil Backup `.ZIP` dari Tab 8 shared hosting.
2. Siapkan VPS (PHP 8.2+, ekstensi sama), arahkan web server (Nginx/Apache)
   `root` ke `public/`, salin proyek + `npm run build` artefak.
3. Isi `.env` VPS: `APP_URL` baru, `DB_SQLITE_JOURNAL_MODE` sesuai storage VPS,
   `SESSION_SECURE_COOKIE=true`.
4. Isi `TRUSTED_PROXIES` dengan rentang CIDR Cloudflare dan aktifkan
   Cloudflare Access di depan origin.
5. Jalankan `php artisan migrate --force` lalu
   `php artisan sekata:bootstrap-master` (idempoten) atau langsung pulihkan
   data dengan **Restore `.ZIP`** sebagai Master (Password + TOTP).
6. Verifikasi `sekata:check-sqlite`, login + 2FA, dan `/verifikasi`.

Migrasi database ke MySQL/PostgreSQL di masa depan cukup mengganti konfigurasi
koneksi: skema sudah portabel (tanpa `ENUM`/`YEAR` MySQL-spesifik; enum ditegakkan
PHP 8.2 Backed Enums) dan logika bisnis berada di `App\Actions\*`.
