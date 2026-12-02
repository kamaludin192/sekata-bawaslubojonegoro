# Sistem Desain UI & Arsitektur Frontend SEKATA (`DESIGN.md`)

**Tanggal:** 2026-12-01  
**Proyek:** SEKATA — Bawaslu Kabupaten Bojonegoro  
**Dokumen Terkait:** [Aturan Agen (`AGENTS.md`)](../AGENTS.md) · [Kebutuhan Bisnis (`PRD.md`)](PRD.md) · [Papan Eksekusi (`SPEC.md`)](SPEC.md) · [Arsitektur & DB (`ARCHITECTURE.md`)](ARCHITECTURE.md) · [Kontrak API (`API_SPEC.md`)](API_SPEC.md) · [Galeri Referensi UI (`references/README.md`)](references/README.md)

---

## 1. Gambaran Umum & Arsitektur Frontend (`Vue 3 + TypeScript + shadcn-vue`)

Frontend SEKATA dibangun ulang dari prototipe HTML/JS statis (`index.html`, `login.html`, `verifikasi.html`, `assets/js/app.js`, [assets/css/main.css](../assets/css/main.css)) serta galeri tangkapan layar UI v4/v5 pada [docs/references/](references/README.md) menggunakan **Inertia.js (CSR)** + **Vue 3 (`<script setup lang="ts">`)** + **TypeScript** + **`shadcn-vue`**, dikompilasi lokal via **Vite** ke `public/build/` tanpa CDN eksternal dan tanpa Node.js SSR daemon di Shared Hosting.

```mermaid
flowchart LR
    U["Browser Internal / Auditor QR"] --> V["Vite Bundle Statis (public/build)"]
    V --> I["Inertia CSR Pages/* (@inertiajs/vue3 + TypeScript)"]
    I --> AuthPages["Pages/Auth/* (Login, ChangePassword, 2FA Setup/Challenge)"]
    I --> PubPage["Pages/Public/Verifikasi.vue (?code= ke Server)"]
    I --> AppShell["Components/layout/* + Pages/Dashboard/Index.vue (8 Tab)"]
    AppShell --> Feat["Features/* (ProgramKerja, Renja, Anggaran, Pleno, Backup)"]
    Feat --> UI["Components/ui/* (shadcn-vue Murni — Zero Logic)"]
    Feat --> Comp["Composables/* (useApiClient.ts, useKurvaS.ts, useIdleSessionGuard.ts)"]
    Comp --> Api["Laravel REST API (/api/v1/*) + X-XSRF-TOKEN Cookie"]
    AppShell --> LocalOnly["localStorage (Hanya sekata_dark_mode)"]
```

---

## 2. Sistem Token Desain Resmi UI v4 (Marun / Slate / Emas)

Seluruh token visual diadaptasi langsung ke CSS variables `shadcn-vue` (`resources/css/app.css`) agar rasa antarmuka pemerintahan Bawaslu (*Government / Financial Trust*) identik dengan [assets/css/main.css](../assets/css/main.css) dan [RENCANA_UI_UX_DAN_MOTION_SEKATA.md](../RENCANA_UI_UX_DAN_MOTION_SEKATA.md):

### 2.1 Palet Warna Inti & Permukaan (*Light Mode* vs. *Dark Mode*)

| Token / Elemen | Mode Terang (*Default*) | Mode Gelap (`.dark` / `dark-mode`) | Fungsi / Keterangan |
| :--- | :--- | :--- | :--- |
| **Aksen Primer Bawaslu** | `#881337` (Hover `#700F2D`) | `#881337` / Rose text `#FDA4AF` | Tombol CTA primer, tab aktif Sidebar (`.nav-item.active`), tombol submit & cetak QR. |
| **Caret & Seleksi Teks** | Caret `#9F1239`, Sel `#FFE4E6` / `#881337` | Sama (kontras terjaga) | Penegasan fokus pengetikan & seleksi tabel. |
| **Signature Top Stripe** | `linear-gradient(90deg, #881337 0%, #9F1239 50%, #D97706 100%)` | Sama (`height: 3px`) | Garis identitas marun–emas pada bagian teratas shell & tirai login. |
| **Kanvas Utama (*Background*)** | `#F6F7F9` | `#0B1120` | Latar belakang kanvas workspace & tirai pra-login (`#0B1120`). |
| **Kartu, Sidebar, Topbar** | `#FFFFFF` (Border `#E2E8F0` / `#CBD5E1`) | `#111827` (Border `#1F2937` / `#273449`) | Permukaan panel utama, header, dan sidebar. |
| **Input & Permukaan Sekunder** | `#FFFFFF` / `#F1F5F9` (Border `#CBD5E1`) | `#1E293B` (Border `#334155`) | Kolom input, select, area kosong, hover baris tabel (`rgba(30,41,59,0.75)`). |
| **Teks Utama & Sekunder** | Primer `#0F172A`, Sekunder `#475569` | Primer `#F8FAFC`/`#E2E8F0`, Muted `#CBD5E1`/`#94A3B8` | Kontras teks ≥ 4.5:1 di kedua mode. |
| **Focus Ring Aksesibilitas** | `2px solid #881337` (offset `2px`) | `2px solid #FBBF24` (offset `2px`) | Indikator keyboard `:focus-visible` wajib di semua kontrol interaktif. |

### 2.2 Token Badge Semantik (Status Anggaran, Pleno, & Peringatan)

| Status / Arti Semantik | Mode Terang | Mode Gelap (`dark-mode`) |
| :--- | :--- | :--- |
| **Bahaya / `POTENSI GESER` / Error** | Teks `#BE123C` / `#E11D48`, Latar `#FFF1F2` | Latar `rgba(136,19,55,0.24)`, Border `rgba(251,113,133,0.35)`, Teks `#FDA4AF` |
| **Peringatan / `PROSES` / Target RPD** | Teks `#B45309` / `#D97706`, Latar Amber pastel | Latar `rgba(180,83,9,0.20)`, Border `rgba(251,191,36,0.35)`, Teks `#FDE68A` |
| **Realisasi Aktual Kurva-S** | Garis `#9F1239`, Fill `rgba(159,18,57,0.10)` | Sama (sumbu grid `#1E293B`, tick `#94A3B8`) |
| **Target RPD Kurva-S** | Garis putus-putus `#D97706` (`borderDash: [5,5]`) | Sama (legenda `#94A3B8`) |
| **Sukses / `TERCAPAI` / `SELESAI`** | Teks `#047857`, Latar Emerald pastel | Latar `rgba(4,120,87,0.22)`, Border `rgba(52,211,153,0.35)`, Teks `#6EE7B7` |
| **Informasi / Terjadwal** | Teks Sky-700/800, Latar Sky-50 | Latar `rgba(3,105,161,0.22)`, Border `rgba(56,189,248,0.35)`, Teks `#7DD3FC` |
| **Terhimpun / Tahap Lanjut** | Teks Indigo-700, Latar Indigo-50 | Latar `rgba(67,56,202,0.22)`, Border `rgba(129,140,248,0.35)`, Teks `#A5B4FC` |

### 2.3 Tipografi (`@fontsource`, Nol CDN Eksternal)
* **Font Antarmuka:** `'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif` — ukuran dasar `0.875rem` (`14px`), *line-height* `1.5`. Input formulir di layar seluler memakai `1rem` (`16px`) agar mencegah auto-zoom iOS Safari, dan `0.875rem` pada desktop (`>= 640px`).
* **Font Angka & Kode (`.font-mono`):** `'IBM Plex Mono', monospace` dikombinasikan dengan **`tabular-nums`** untuk seluruh nilai Rupiah (`pagu`, `serapan`, `sisa`), persentase capaian, `kode_program`, `kode_kegiatan`, `kode_butir`, `kode_pleno`, NIP, tenggat, dan hash verifikasi QR (`/verifikasi`).

---

## 3. Aturan Mode Layar, Motion Pra-Login, & Cetak

1. **Dark Mode (`Components/layout/DarkModeToggle.vue`):**
   - Mengelola class `.dark` / `dark-mode` pada root aplikasi serta me-render ulang tema grid/label Chart.js (`useKurvaS.ts`). Status preferensi UI ini adalah satu-satunya kunci yang disimpan di `localStorage` (`sekata_dark_mode`).
2. **Mode Paparan Pleno (`body.presentation-mode`):**
   - Menyembunyikan Sidebar (`<aside>`) dan Header (`<header>`), serta memunculkan bar kontrol keluar `#presentationExitBar` (aksen marun `#881337` dan badge amber `Mode Paparan Pleno`) untuk layar rapat paripurna fullscreen; dapat ditutup via tombol atau tombol `Escape`.
3. **Aturan Cetak Resmi (`@media print`):**
   - `@page { size: A4 landscape; margin: 12mm 14mm; }`
   - Elemen `.no-print` disembunyikan, `.print-only` (`PrintKopReport`) ditampilkan dengan latar putih murni (`#FFFFFF`), teks hitam (`#000000`), dan tabel berbatas `1px solid #94A3B8` pada ukuran `9pt`.
4. **Tirai Pembuka Pra-Login (`Pages/Auth/Login.vue`):**
   - Mempertahankan animasi tirai `#loginIntroCurtain` (`#0B1120`, segel logo Bawaslu di `.intro-seal-wrap` `#FFFFFF`, horizon marun-emas `#9F1239 -> #D97706`, durasi total ±`820ms` kurva GPU-only `cubic-bezier(0.16, 1, 0.3, 1)`), tombol **Lewati (`Esc`)**, *watchdog timer*, serta dukungan `@media (prefers-reduced-motion: reduce)`.
   - Panel *"Opsi simulasi peran lokal"* dan fallback offline simulasi **dihapus total**.
5. **Pengaman Sesi Idle (`Composables/useIdleSessionGuard.ts` + `Components/layout/IdleWarningDialog.vue`):**
   - Memantau aktivitas pengguna dan menampilkan dialog peringatan sebelum batas sesi *idle* 60 menit habis agar pengguna dapat memperpanjang sesi atau menyimpan isian form sebelum redirect otomatis.

---

## 4. Pemetaan 8 Tab Utama UI v4 & Komponen `shadcn-vue`

Prinsip pemisahan ketat:
* **`resources/js/Components/ui/`**: Berisi komponen primitif `shadcn-vue` murni (`Button`, `Dialog`, `AlertDialog`, `Table`, `Input`, `Select`, `Badge`, `Tabs`, `Card`, `Toast`/`Sonner`) — **dilarang keras menaruh logika bisnis atau panggilan `/api/v1/*` di dalamnya**.
* **`resources/js/Features/*`**: Merakit komponen UI `shadcn-vue` menjadi modul domain dan berinteraksi ke server via `Composables/useApiClient.ts`.

| # | Tab Sidebar UI v4 | Modul Domain (`Features/`) | Komponen UI v4 Dipertahankan & Modal Penunjang | Tambahan Produksi Laravel + SQLite |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **Ringkasan Eksekutif** (`dashboard`) | `Features/Anggaran/` | KPI Cards, Kurva-S (`useKurvaS.ts`), Distribusi Status (`Chart.js`), Urgent Tasks. | Tombol **Atur Target RPD** (`rpd_targets`) & **Cetak Kop & QR (`anggaran_ringkasan`)** untuk `Master`/`Admin`. |
| **2** | **Program Kerja** (`program`) | `Features/ProgramKerja/` | Tabel sasaran/capaian, modal Tambah/Edit Program (`modalProgram`). | Tombol **Arsip/Hapus Aman** (`AlertDialog`) dengan error guard jika masih ada RENJA aktif. |
| **3** | **RENJA** (`renja`) | `Features/Renja/` & `Features/Anggaran/` | Tabel, filter, Tambah (`modalRenja`), Realisasi (`modalRealisasi`), Revisi Pagu (`modalRevisiPagu`), Impor/Ekspor Excel (`modalImport`), Cetak Kop & QR (`renja_rekap`). | Tombol **Edit Rincian RENJA** (kolom `pagu` & `pagu_semula` **terkunci read-only**), kolom wajib **Tanggal Realisasi**, **Arsip Aman**, & penerbitan token server sebelum cetak. |
| **4** | **Jadwal** (`jadwal`) | `Features/Renja/` | Pemisahan agenda terjadwal vs kegiatan belum bertanggal. | Tombol pintas **Jadwalkan / Edit Tanggal** (membuka modal Edit RENJA). |
| **5** | **Notulen & Lembar Pleno** (`notulen`) | `Features/Pleno/` | Catat notulen (`modalNotulen`), Pratinjau Lembar Pleno (`modalLembarPlenoPreview`). | Tombol **Edit Notulen** & **Arsip Aman** (terkunci jika `MASUK PLENO`), tombol **Sahkan ke Keputusan Pleno** (`Master`), & unduhan `.DOC` server-side (`GET /api/v1/notulen/export-doc`) dengan QR PNG *inline*. |
| **6** | **Keputusan Pleno** (`pleno`) | `Features/Pleno/` | Tetapkan Pleno (`modalPleno`), Tindak Lanjut & Bukti (`modalCompletePleno`), Pratinjau Bukti (`modalPreviewDoc`), Berita Acara (`modalBeritaAcara`). | **Edit Instruksi Pleno**, **Buka Kembali (`reopen`)**, & **Arsip Aman** (`Master`); stream bukti privat (`GET /api/v1/pleno/{id}/bukti`); & unduhan `.DOC` server-side (`GET /api/v1/pleno/export-doc`) dengan QR PNG *inline*. |
| **7** | **Manajemen Pengguna** (`users`) | `Features/Backup/` *(Panel Admin/Users)* | Tabel akun & Tambah/Edit Akun (`modalUser`, tanpa sandi manual / tanpa divisi; `Master`/`Admin`). | Modal **One-Time Random Password Reveal** (salin sekali), dialog re-auth `Master`, serta sub-tab **Tahun Anggaran** & **Audit Log**. |
| **8** | **Tautan & Cadangan** (`tautan`) | `Features/Backup/` | Portal tautan eksternal/verifikasi, Backup & Restore. | Panel **Sesi Perangkat Saya** (*Keluar Semua Perangkat*), **Backup & Restore `.ZIP`** (konfirmasi Password + TOTP & info batas unggah), dan **Riwayat Verifikasi QR** (`Master` cabut). |

---

## 5. Kontrak State, Halaman Auth/Verifikasi, & Kebijakan Aset Vite

1. **Halaman Auth (`Pages/Auth/`):**
   - `Login.vue`, `ChangePassword.vue`, `TwoFactorSetup.vue` (tampilkan QR SVG lokal dari backend + kode Base32 + layar konfirmasi 8 Recovery Codes sekali pakai dengan tombol Salin/Unduh), dan `TwoFactorChallenge.vue` memakai Inertia `useForm` ke `routes/web.php`.
2. **Halaman Verifikasi Publik (`Pages/Public/Verifikasi.vue`):**
   - Menggantikan `verifikasi.html`. Hanya membaca props Inertia hasil query backend atas `?code=` dan merender variasi metadata non-sensitif untuk `renja_rekap`, `anggaran_ringkasan`, `lembar_pleno`, dan `berita_acara_pleno` memakai `.font-mono` `tabular-nums` dan badge status (`SAH`, `DICABUT`, `TIDAK TERDAFTAR`).
3. **Pembersihan `localStorage` & Aset Bebas CDN:**
   - Menghapus `sekata_v5_*`, `sekata_pro_*`, `sekata_csrf`, dan `sekata_auth_mode` saat inisialisasi `app.ts`.
   - Seluruh aset dibundel via `npm run build` setelah lolos pemeriksaan tipe **`vue-tsc --noEmit`**, tanpa satu pun URL CDN runtime (`cdn.tailwindcss.com`, `unpkg.com`, `jsdelivr`, `cdnjs`, `cdn.sheetjs.com`, `fonts.googleapis.com`).
