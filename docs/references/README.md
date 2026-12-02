# Galeri Referensi Visual UI v4 / v5 SEKATA

Direktori ini menyimpan tangkapan layar prototipe antarmuka resmi SEKATA (`index.html`, `login.html`, `verifikasi.html`) sebagai **acuan visual** saat membangun ulang komponen Vue 3 + `shadcn-vue` sesuai [docs/DESIGN.md](../DESIGN.md) dan [AGENTS.md](../../AGENTS.md).

## Daftar Tangkapan Layar

| Berkas | Viewport | Cakupan Visual & Catatan Implementasi Produksi |
| :--- | :---: | :--- |
| [00-login-desktop.png](00-login-desktop.png) | `1280x800` | Split layout marun–slate + segel Bawaslu (`Login.vue`). **Wajib dibuang di produksi:** panel *"Opsi simulasi peran lokal"*. |
| [00-login-mobile.png](00-login-mobile.png) | `390x844` | Tata letak responsif mobile halaman login (`1rem` input font agar aman dari auto-zoom iOS). |
| [01-tab-dashboard.png](01-tab-dashboard.png) | `1280x800` | Tab 1 **Ikhtisar Eksekutif** (Master Cockpit, alert Potensi Geser, KPI Rupiah `tabular-nums`, Kurva-S, Distribusi Status). |
| [02-tab-program.png](02-tab-program.png) | `1280x800` | Tab 2 **Program Kerja** (Dimensi 1; tambahkan tombol *Arsip Aman* + *guard* jika masih punya RENJA aktif). |
| [03-tab-renja.png](03-tab-renja.png) | `1280x800` | Tab 3 **Data RENJA & POK** (Dimensi 2 & 4; tombol Edit RENJA wajib mengunci kolom `pagu` & `pagu_semula` *read-only*). |
| [04-tab-jadwal.png](04-tab-jadwal.png) | `1280x800` | Tab 4 **Jadwal Kegiatan** (Agenda terjadwal vs pos belum bertanggal). |
| [05-tab-notulen.png](05-tab-notulen.png) | `1280x800` | Tab 5 **Notulen & Lembar Pleno** (Alur Usulan -> Lembar Pleno -> Sahkan Pleno; unduhan `.DOC` dirakit server-side). |
| [06-tab-pleno.png](06-tab-pleno.png) | `1280x800` | Tab 6 **Keputusan Pleno** (`Master` edit/reopen/arsip aman; bukti lampiran dialirkan dari `storage/app/private/`). |
| [07-tab-users.png](07-tab-users.png) | `1280x800` | Tab 7 **Manajemen Pengguna** (Produksi: tambah modal sandi acak sekali-tampil, sub-tab Tahun Anggaran, & Audit Log). |
| [08-tab-tautan.png](08-tab-tautan.png) | `1280x800` | Tab 8 **Portal & Backup Data** (Produksi: Sesi Perangkat, Backup/Restore `.ZIP`, & Riwayat Verifikasi QR). |
| [09-dark-mode-dashboard.png](09-dark-mode-dashboard.png) | `1280x800` | Acuan palet **Dark Mode** (`.dark-mode`: kanvas `#0B1120`, kartu `#111827`, kontras teks & sumbu Chart.js). |
| [10-mode-paparan-pleno.png](10-mode-paparan-pleno.png) | `1280x800` | Acuan **Mode Paparan Pleno** (Sidebar & topbar tersembunyi, top bar keluar `#presentationExitBar`). |
| [11-verifikasi-qr-valid.png](11-verifikasi-qr-valid.png) | `1280x800` | Halaman `/verifikasi` status **SAH** (Produksi: hanya baca `?code=` ke database server). |
| [11-verifikasi-qr-invalid.png](11-verifikasi-qr-invalid.png) | `1280x800` | Halaman `/verifikasi` status parameter **TIDAK VALID / DICABUT**. |
