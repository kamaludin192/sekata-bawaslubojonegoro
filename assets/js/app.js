function safeCreateIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
}

safeCreateIcons();

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/* ==========================================================================
   INITIAL SEED DATA v5 (TANPA SEKAT DIVISI — 4 DIMENSI, 3 PERAN)
   ========================================================================== */

const INITIAL_PROGRAMS = [
    {
        id: "PRG-2026-01",
        ta: "2026",
        nama: "Pengawasan Pemutakhiran Data Pemilih & Pencegahan Pelanggaran",
        pj: "Ketua Bawaslu Bojonegoro",
        target: "100% Kecamatan Tersupervisi & Rekap Data Akurat",
        capaian: 78,
        status: "BERJALAN",
        ket: "Fokus pengawalan coklit & pengawasan melekat di seluruh kecamatan."
    },
    {
        id: "PRG-2026-02",
        ta: "2026",
        nama: "Penegakan Kepatuhan Penanganan Pelanggaran & Sengketa Proses",
        pj: "Pimpinan Bawaslu Bojonegoro",
        target: "Tindak Lanjut Laporan Tepat Waktu 100%",
        capaian: 55,
        status: "BERJALAN",
        ket: "Penguatan koordinasi sentra penegakan hukum dan dokumentasi kasus."
    },
    {
        id: "PRG-2026-03",
        ta: "2026",
        nama: "Tata Kelola Kesekretariatan, SDM & Tertib Administrasi Keuangan",
        pj: "Administrator Sekretariat",
        target: "Realisasi Anggaran >95% & Zero Temuan SPJ",
        capaian: 64,
        status: "BERJALAN",
        ket: "Konsolidasi SPJ bulanan serta pemeliharaan sarana pendukung kerja."
    },
    {
        id: "PRG-2025-01",
        ta: "2025",
        nama: "Evaluasi Menyeluruh Pengawasan Pemilihan Serentak Tahun 2025",
        pj: "Ketua Bawaslu Bojonegoro",
        target: "Buku Laporan Akhir & Arsip Kelembagaan",
        capaian: 100,
        status: "TERCAPAI",
        ket: "Telah disahkan dalam rapat pleno akhir tahun anggaran 2025."
    }
];

const INITIAL_RENJA = [
    {
        id: "RJ-2026-01",
        ta: "2026",
        programId: "PRG-2026-01",
        nama: "Rapat Kerja Teknis Pengawasan Pemutakhiran Data Pemilih Berkelanjutan",
        kelompok: "Non-Operasional",
        tipe: "Rapat Biasa",
        tanggal: "2026-11-28",
        pagu: 45000000,
        serapan: 42500000,
        tahap: "Cair SP2D",
        status: "TERLAKSANA DAN TERSERAP"
    },
    {
        id: "RJ-2026-02",
        ta: "2026",
        programId: "PRG-2026-02",
        nama: "Supervisi dan Monitoring Penanganan Pelanggaran ke Panwaslu Kecamatan",
        kelompok: "Non-Operasional",
        tipe: "Perjalanan Dinas",
        tanggal: "2026-12-03",
        pagu: 32000000,
        serapan: 12000000,
        tahap: "Terbit SPM",
        status: "BERJALAN"
    },
    {
        id: "RJ-2026-03",
        ta: "2026",
        programId: "PRG-2026-03",
        nama: "Bimbingan Teknis Penguatan Kapasitas SDM & Tata Naskah Kelembagaan",
        kelompok: "Non-Operasional",
        tipe: "Rapat Biasa",
        tanggal: "2026-11-18",
        pagu: 28000000,
        serapan: 0,
        tahap: "Verifikasi BPP",
        status: "TERLAKSANA BELUM TERSERAP"
    },
    {
        id: "RJ-2026-04",
        ta: "2026",
        programId: "PRG-2026-03",
        nama: "Pemeliharaan Rutin Peralatan Kantor, Server Lokal, dan Jaringan Internet",
        kelompok: "Operasional",
        tipe: "Operasional Rutin",
        tanggal: null,
        pagu: 24000000,
        serapan: 18500000,
        tahap: "Cair SP2D",
        status: "BERJALAN"
    },
    {
        id: "RJ-2026-05",
        ta: "2026",
        programId: "PRG-2026-02",
        nama: "Sosialisasi Regulasi Penyelesaian Sengketa Proses bagi Pemangku Kepentingan",
        kelompok: "Non-Operasional",
        tipe: "Rapat Biasa",
        tanggal: "2026-10-15",
        pagu: 35000000,
        serapan: 0,
        tahap: "Belum Diajukan",
        status: "POTENSI GESER"
    },
    {
        id: "RJ-2025-01",
        ta: "2025",
        programId: "PRG-2025-01",
        nama: "Evaluasi Akhir Tahapan Pengawasan Pemilihan Serentak Kabupaten Bojonegoro",
        kelompok: "Non-Operasional",
        tipe: "Rapat Biasa",
        tanggal: "2025-12-10",
        pagu: 50000000,
        serapan: 49200000,
        tahap: "Cair SP2D",
        status: "TERLAKSANA DAN TERSERAP"
    }
];

const INITIAL_REVISI_PAGU = [
    {
        nomor: "POK-REV-01/2026",
        renjaId: "RJ-2026-01",
        paguLama: 40000000,
        paguBaru: 45000000,
        keterangan: "Penambahan pagu rapat kerja teknis dari efisiensi belanja ATK sesuai arahan pimpinan.",
        waktu: "2026-09-14"
    }
];

const INITIAL_NOTULEN = [
    {
        id: "NTL-2026-01",
        ta: "2026",
        nomorLembar: "Lembar Pleno #43/2026",
        tanggalCatat: "2026-11-24",
        pengusul: "Ketua Bawaslu Bojonegoro",
        jabatan: "Pimpinan (Master)",
        pokok: "Optimalisasi sisa anggaran RJ-2026-05 untuk supervisi kecamatan",
        catatan: "Notulen mencatat usulan Ketua agar pos RJ-2026-05 yang berstatus potensi geser dialihkan mendukung supervisi pengawasan di 28 kecamatan.",
        status: "TERHIMPUN LEMBAR PLENO"
    },
    {
        id: "NTL-2026-02",
        ta: "2026",
        nomorLembar: "Lembar Pleno #43/2026",
        tanggalCatat: "2026-11-24",
        pengusul: "Anggota Bawaslu (Pengampu Hukum)",
        jabatan: "Pimpinan (Master)",
        pokok: "Penyeragaman batas waktu serah terima kuitansi SPJ paling lambat H+3",
        catatan: "Diusulkan agar setiap staf pelaksana menyerahkan kelengkapan SPJ maksimal 3 hari kerja setelah kegiatan selesai demi tertib anggaran.",
        status: "DICATAT NOTULEN"
    },
    {
        id: "NTL-2026-03",
        ta: "2026",
        nomorLembar: "Lembar Pleno #41/2026",
        tanggalCatat: "2026-11-14",
        pengusul: "Ketua Bawaslu Bojonegoro",
        jabatan: "Pimpinan (Master)",
        pokok: "Penyusunan rekapitulasi hasil pengawasan pemutakhiran data ke Provinsi",
        catatan: "Sudah dihimpun dalam Lembar Pleno #41/2026 dan resmi ditetapkan menjadi Keputusan Pleno PL-2026-01.",
        status: "MASUK PLENO"
    }
];

const INITIAL_PLENO = [
    {
        id: "PL-2026-01",
        ta: "2026",
        notulenId: "NTL-2026-03",
        asalUsulan: "Ketua Bawaslu Bojonegoro (Pimpinan)",
        sidang: "Pleno Rutin #41/2026",
        tanggalRapat: "2026-11-15",
        isi: "Menyusun rekapitulasi hasil pengawasan pemutakhiran data dan menyampaikan laporan resmi ke Bawaslu Provinsi Jawa Timur.",
        pelaksana: "Ahmad Fauzi, S.H.",
        deadline: "2026-11-30",
        status: "PROSES",
        buktiNama: null,
        buktiDataUrl: null,
        catatanSelesai: ""
    },
    {
        id: "PL-2026-02",
        ta: "2026",
        notulenId: null,
        asalUsulan: "Arahan Pimpinan Rapat Pleno #42",
        sidang: "Pleno Rutin #42/2026",
        tanggalRapat: "2026-11-20",
        isi: "Melakukan verifikasi kelengkapan SPJ kegiatan bimtek bulan berjalan sebelum batas akhir pengajuan pencairan.",
        pelaksana: "Siti Rahmawati, S.E.",
        deadline: "2026-12-05",
        status: "BELUM SELESAI",
        buktiNama: null,
        buktiDataUrl: null,
        catatanSelesai: ""
    }
];

const INITIAL_USERS = [
    { id: 1, nip: "198204102010011001", nama: "Ketua Bawaslu Bojonegoro", jabatan: "Ketua / Pimpinan Bawaslu", email: "master@bojonegoro.bawaslu.go.id", role: "Master", aktif: true },
    { id: 2, nip: "198805122015031002", nama: "Administrator & Notulen Sekretariat", jabatan: "Administrator Tunggal & Notulen Pleno", email: "admin@bojonegoro.bawaslu.go.id", role: "Admin", aktif: true },
    { id: 3, nip: "199207142019031008", nama: "Ahmad Fauzi, S.H.", jabatan: "Staf Pelaksana Pengawasan", email: "fauzi@bojonegoro.bawaslu.go.id", role: "User", aktif: true },
    { id: 4, nip: "199411032020122011", nama: "Siti Rahmawati, S.E.", jabatan: "Staf Pelaksana Keuangan", email: "siti.rahmawati@bojonegoro.bawaslu.go.id", role: "User", aktif: true }
];

let programData = JSON.parse(localStorage.getItem('sekata_v5_programs')) || JSON.parse(JSON.stringify(INITIAL_PROGRAMS));
let renjaData = JSON.parse(localStorage.getItem('sekata_v5_renja')) || JSON.parse(JSON.stringify(INITIAL_RENJA));
let revisiPaguData = JSON.parse(localStorage.getItem('sekata_v5_revisi')) || JSON.parse(JSON.stringify(INITIAL_REVISI_PAGU));
let notulenData = JSON.parse(localStorage.getItem('sekata_v5_notulen')) || JSON.parse(JSON.stringify(INITIAL_NOTULEN));
let plenoData = JSON.parse(localStorage.getItem('sekata_v5_pleno')) || JSON.parse(JSON.stringify(INITIAL_PLENO));
let usersData = JSON.parse(localStorage.getItem('sekata_v5_users')) || JSON.parse(JSON.stringify(INITIAL_USERS));

let activeTabId = 'dashboard';
let isCompactTable = false;
let kurvaSChartInst = null;
let statusChartInst = null;
let lastFocusedBeforeModal = null;

const ROLE_META = {
    Master: {
        label: 'Master (Pimpinan)',
        navTitle: 'Ikhtisar Eksekutif',
        pageTitle: 'Kontrol Penuh Tata Kelola Kelembagaan',
        tabs: ['dashboard', 'program', 'renja', 'jadwal', 'notulen', 'pleno', 'users', 'tautan']
    },
    Admin: {
        label: 'Admin (Notulen)',
        navTitle: 'Ikhtisar Kontrol Admin',
        pageTitle: 'Administrasi Sistem, Notulensi & Tertib Anggaran',
        tabs: ['dashboard', 'program', 'renja', 'jadwal', 'notulen', 'pleno', 'users', 'tautan']
    },
    User: {
        label: 'User (Staf Pelaksana)',
        navTitle: 'Meja Kerja Staf',
        pageTitle: 'Dashboard Pemantauan & Instruksi Keputusan Pleno',
        tabs: ['dashboard', 'program', 'renja', 'jadwal', 'notulen', 'pleno', 'tautan']
    }
};

function getActiveTa() {
    return document.getElementById('tahunAnggaranSelector')?.value || '2026';
}

function getActiveRole() {
    return document.getElementById('roleSelector')?.value || 'Master';
}

function canManageData(role) {
    return role === 'Master' || role === 'Admin';
}

function persistData() {
    localStorage.setItem('sekata_v5_programs', JSON.stringify(programData));
    localStorage.setItem('sekata_v5_renja', JSON.stringify(renjaData));
    localStorage.setItem('sekata_v5_revisi', JSON.stringify(revisiPaguData));
    localStorage.setItem('sekata_v5_notulen', JSON.stringify(notulenData));
    localStorage.setItem('sekata_v5_pleno', JSON.stringify(plenoData));
    localStorage.setItem('sekata_v5_users', JSON.stringify(usersData));
}

function resetDemoData() {
    if (!confirm("Kembalikan seluruh data simulasi SEKATA ke kondisi awal (TA 2025/2026)?")) return;
    programData = JSON.parse(JSON.stringify(INITIAL_PROGRAMS));
    renjaData = JSON.parse(JSON.stringify(INITIAL_RENJA));
    revisiPaguData = JSON.parse(JSON.stringify(INITIAL_REVISI_PAGU));
    notulenData = JSON.parse(JSON.stringify(INITIAL_NOTULEN));
    plenoData = JSON.parse(JSON.stringify(INITIAL_PLENO));
    usersData = JSON.parse(JSON.stringify(INITIAL_USERS));
    persistData();
    refreshAll();
    showToast("Seluruh data simulasi berhasil dipulihkan ke kondisi awal.", "info");
}

function formatRp(num) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0);
}

function getProgramBadge(status) {
    const map = {
        "PERENCANAAN": "bg-slate-100 text-slate-700 border-slate-300",
        "BERJALAN": "bg-sky-50 text-sky-700 border-sky-200",
        "TERCAPAI": "bg-emerald-50 text-emerald-700 border-emerald-200",
        "PERLU ATENSI": "bg-rose-50 text-rose-700 border-rose-200"
    };
    return map[status] || map["BERJALAN"];
}

function getStatusBadge(status) {
    const map = {
        "BERJALAN": "bg-sky-50 text-sky-700 border-sky-200",
        "TERLAKSANA DAN TERSERAP": "bg-emerald-50 text-emerald-700 border-emerald-200",
        "TERLAKSANA BELUM TERSERAP": "bg-amber-50 text-amber-800 border-amber-200",
        "BELUM TERLAKSANA": "bg-slate-100 text-slate-700 border-slate-200",
        "POTENSI GESER": "bg-rose-50 text-rose-700 border-rose-200"
    };
    return map[status] || "bg-slate-100 text-slate-700 border-slate-200";
}

function getTahapBadge(tahap) {
    const map = {
        "Belum Diajukan": "bg-slate-100 text-slate-600",
        "Pengajuan SPJ": "bg-sky-50 text-sky-700 border border-sky-200",
        "Verifikasi BPP": "bg-amber-50 text-amber-800 border border-amber-200",
        "Terbit SPM": "bg-indigo-50 text-indigo-700 border border-indigo-200",
        "Cair SP2D": "bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold"
    };
    return map[tahap] || "bg-slate-100 text-slate-600";
}

function getDeadlineCountdown(deadlineStr) {
    if (!deadlineStr) return { text: 'Tanpa Tenggat', cls: 'bg-slate-100 text-slate-600 border-slate-200' };
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const dl = new Date(deadlineStr + 'T00:00:00');
    const diffDays = Math.round((dl - today) / 86400000);
    if (diffDays < 0) return { text: `Terlambat ${Math.abs(diffDays)} hari`, cls: 'bg-rose-50 text-rose-800 border-rose-200' };
    if (diffDays === 0) return { text: 'Jatuh Tempo Hari Ini', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
    if (diffDays <= 7) return { text: `H-${diffDays}`, cls: 'bg-amber-50 text-amber-800 border-amber-200' };
    return { text: `H-${diffDays}`, cls: 'bg-sky-50 text-sky-700 border-sky-200' };
}

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('sekata_dark_mode', isDark ? '1' : '0');
    document.getElementById('btnDarkMode').innerHTML = isDark
        ? `<i data-lucide="sun" class="w-4 h-4 text-amber-400"></i>`
        : `<i data-lucide="moon" class="w-4 h-4"></i>`;
    safeCreateIcons();
    renderCharts();
}

function togglePresentationMode() {
    document.body.classList.toggle('presentation-mode');
    document.getElementById('presTaLabel').textContent = getActiveTa();
    safeCreateIcons();
}

function toggleTableDensity() {
    isCompactTable = !isCompactTable;
    document.getElementById('renjaTable').classList.toggle('table-compact', isCompactTable);
    document.getElementById('btnDensity').innerHTML = isCompactTable
        ? `<i data-lucide="rows-2" class="w-3.5 h-3.5"></i><span>Lega</span>`
        : `<i data-lucide="rows-3" class="w-3.5 h-3.5"></i><span>Ringkas</span>`;
    safeCreateIcons();
}

function changeTahunAnggaran() {
    const ta = getActiveTa();
    document.getElementById('printTaBadge').textContent = `TA ${ta}`;
    document.getElementById('jadwalTaBadge').textContent = `TA ${ta}`;
    refreshAll();
    showToast(`Tampilan beralih ke Tahun Anggaran ${ta}.`, "info");
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const styles = {
        success: "bg-slate-900 text-white border-l-4 border-emerald-500",
        info: "bg-slate-900 text-white border-l-4 border-sky-500",
        warning: "bg-amber-900 text-white border-l-4 border-amber-400",
        error: "bg-rose-950 text-white border-l-4 border-rose-500"
    };
    const toast = document.createElement('div');
    toast.className = `${styles[type]} px-4 py-3 rounded-lg shadow-lg text-xs font-medium flex items-center gap-2.5 max-w-sm pointer-events-auto transition-opacity`;
    toast.innerHTML = `<span class="flex-1">${escapeHtml(message)}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 250);
    }, 3400);
}

/* ==========================================================================
   NAVIGATION & 3-ROLE CONTROL COCKPIT (MASTER / ADMIN / USER)
   ========================================================================== */

function switchTab(tabId) {
    const roleCfg = ROLE_META[getActiveRole()] || ROLE_META.Master;
    if (!roleCfg.tabs.includes(tabId)) {
        tabId = 'dashboard';
    }
    activeTabId = tabId;

    document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
    const target = document.getElementById(`tab-${tabId}`);
    if (target) target.classList.remove('hidden');

    document.querySelectorAll('.nav-item').forEach(btn => {
        btn.classList.remove('active');
        btn.classList.add('text-slate-600');
        if (btn.dataset.tab === tabId) {
            btn.classList.add('active');
            btn.classList.remove('text-slate-600');
        }
    });

    const titles = {
        dashboard: [roleCfg.navTitle, roleCfg.pageTitle],
        program: ["Program Kerja", "Dimensi 1: Program Kerja Kelembagaan"],
        renja: ["Data RENJA & POK", "Dimensi 2 & 4: Data RENJA, Realisasi SP2D & Revisi POK"],
        jadwal: ["Jadwal Kegiatan", "Agenda Pelaksanaan & Pos Belum Terjadwal"],
        notulen: ["Notulen & Lembar Pleno", "Dimensi 3: Catatan Notulen (Usulan Siapa) & Lembar Pleno"],
        pleno: ["Keputusan Pleno", "Dimensi 3: Register Keputusan Pleno & Instruksi Pimpinan"],
        users: ["Manajemen Pengguna", "Kelola Akun Sistem (Master / 1 Admin Aktif / User)"],
        tautan: ["Portal & Backup", "Portal Layanan Internal & Pencadangan JSON"]
    };
    document.getElementById('breadcrumbCurrent').textContent = titles[tabId][0];
    document.getElementById('pageTitle').textContent = titles[tabId][1];
    document.getElementById('sidebar').classList.add('-translate-x-full');

    if (tabId === 'dashboard') renderCharts();
}

function renderRoleWorkspace() {
    const container = document.getElementById('roleWorkspaceSection');
    if (!container) return;

    const ta = getActiveTa();
    const role = getActiveRole();
    const activeEmail = localStorage.getItem('sekata_pro_email') || `${role.toLowerCase()}@bojonegoro.bawaslu.go.id`;
    const authMode = localStorage.getItem('sekata_auth_mode') === 'server' ? 'Server Terhubung' : 'Simulasi Lokal';

    const taPrograms = programData.filter(p => p.ta === ta);
    const taRenja = renjaData.filter(r => r.ta === ta);
    const taNotulen = notulenData.filter(n => n.ta === ta);
    const taPleno = plenoData.filter(p => p.ta === ta);

    const totalPagu = taRenja.reduce((a, b) => a + b.pagu, 0);
    const totalSerapan = taRenja.reduce((a, b) => a + b.serapan, 0);
    const pctSerapan = totalPagu > 0 ? ((totalSerapan / totalPagu) * 100).toFixed(1) : '0.0';
    const readyLembar = taNotulen.filter(n => n.status !== 'MASUK PLENO');
    const activePleno = taPleno.filter(p => p.status !== 'SELESAI');

    if (role === 'Master') {
        const lembarRows = readyLembar.slice(0, 3).map(n => `
            <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold text-slate-700">${escapeHtml(n.id)} • ${escapeHtml(n.nomorLembar)}</p>
                    <p class="text-xs font-medium text-slate-900 truncate">${escapeHtml(n.pokok)}</p>
                    <p class="text-[11px] text-rose-900">Usulan: ${escapeHtml(n.pengusul)} (${escapeHtml(n.jabatan)})</p>
                </div>
                <button type="button" onclick="openPromoteToPlenoModal('${n.id}')" class="px-2.5 py-1 rounded bg-[#881337] hover:bg-[#700F2D] text-white text-[11px] font-semibold shrink-0">Masukkan ke Pleno</button>
            </div>
        `).join('') || `<p class="text-xs text-slate-500 py-2">Seluruh butir Lembar Pleno telah diputuskan ke Register Pleno.</p>`;

        const plenoRows = activePleno.slice(0, 3).map(pl => {
            const cd = getDeadlineCountdown(pl.deadline);
            return `
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-900 truncate">${escapeHtml(pl.isi)}</p>
                        <p class="text-[11px] text-slate-500">Pelaksana: ${escapeHtml(pl.pelaksana)} • ${escapeHtml(pl.sidang)}</p>
                    </div>
                    <span class="font-mono text-[10px] font-semibold px-2 py-0.5 rounded border shrink-0 ${cd.cls}">${cd.text}</span>
                </div>
            `;
        }).join('') || `<p class="text-xs text-slate-500 py-2">Seluruh keputusan pleno telah tuntas dilaksanakan.</p>`;

        container.innerHTML = `
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
                <div>
                    <h2 class="font-bold text-slate-900">Kontrol Eksekutif Pimpinan — Bawaslu Kab. Bojonegoro (TA ${ta})</h2>
                    <p class="text-xs text-slate-500 mt-1"><span class="font-semibold text-rose-900">Master • Pimpinan (${escapeHtml(activeEmail)}, ${authMode})</span> • ${taPrograms.length} program berjalan • serapan ${pctSerapan}% • ${readyLembar.length} butir di Lembar Pleno.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="openLembarPlenoPreview()" class="px-3 py-1.5 rounded-lg bg-[#881337] hover:bg-[#700F2D] text-white text-xs font-semibold">Tinjau Lembar Pleno (${readyLembar.length})</button>
                    <button type="button" onclick="openPlenoModal()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Tetapkan Pleno</button>
                    <button type="button" onclick="togglePresentationMode()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Mode Paparan</button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-4">
                <div>
                    <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100"><strong class="text-slate-800">Himpunan Lembar Pleno Siap Diputuskan</strong><button type="button" onclick="switchTab('notulen')" class="text-[11px] font-semibold text-rose-800 hover:underline">Buka Notulen</button></div>
                    <div class="divide-y divide-slate-200/80">${lembarRows}</div>
                </div>
                <div>
                    <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100"><strong class="text-slate-800">Instruksi Keputusan Pleno Aktif</strong><button type="button" onclick="switchTab('pleno')" class="text-[11px] font-semibold text-rose-800 hover:underline">Buka Register</button></div>
                    <div class="divide-y divide-slate-200/80">${plenoRows}</div>
                </div>
            </div>
        `;
    } else if (role === 'Admin') {
        const activeAdmins = usersData.filter(u => u.role === 'Admin' && u.aktif).length;
        const noDateCount = taRenja.filter(r => !r.tanggal).length;
        const geserItems = taRenja.filter(r => r.status === 'POTENSI GESER' || !r.tanggal).slice(0, 3);
        const opsRows = geserItems.map(item => `
            <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold text-slate-700">${escapeHtml(item.id)} • ${escapeHtml(item.kelompok)}</p>
                    <p class="text-xs font-medium text-slate-900 truncate">${escapeHtml(item.nama)}</p>
                    <p class="text-[11px] text-amber-800">${!item.tanggal ? 'Tanggal pelaksanaan belum ditentukan' : 'Status: POTENSI GESER'}</p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="openRealisasiModal('${item.id}')" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-[11px] font-semibold">Kontrol</button>
                    <button type="button" onclick="openRevisiPaguModal('${item.id}')" class="px-2.5 py-1 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-[11px] font-semibold">Catat POK</button>
                </div>
            </div>
        `).join('') || `<p class="text-xs text-emerald-700 font-medium py-2">Seluruh pos RENJA TA ${ta} terjadwal baik dan tanpa deviasi pergeseran.</p>`;

        container.innerHTML = `
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
                <div>
                    <h2 class="font-bold text-slate-900">Meja Administrator &amp; Notulen Pleno (TA ${ta})</h2>
                    <p class="text-xs text-slate-500 mt-1"><span class="font-semibold text-slate-800">Admin Tunggal (${activeAdmins}/1 aktif • ${escapeHtml(activeEmail)})</span> • ${taNotulen.length} catatan notulen • ${noDateCount} kegiatan belum bertanggal • ${revisiPaguData.length} catatan revisi POK.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="openModal('modalNotulen')" class="px-3 py-1.5 rounded-lg bg-[#881337] hover:bg-[#700F2D] text-white text-xs font-semibold">+ Catat Notulen</button>
                    <button type="button" onclick="switchTab('renja')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Kelola RENJA &amp; POK</button>
                    <button type="button" onclick="switchTab('users')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Kelola Akun (${usersData.length})</button>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100"><strong class="text-slate-800">Pos Memerlukan Kelengkapan Jadwal atau Pengendalian Anggaran</strong><button type="button" onclick="switchTab('jadwal')" class="text-[11px] font-semibold text-rose-800 hover:underline">Lihat Jadwal</button></div>
                <div class="divide-y divide-slate-200/80">${opsRows}</div>
            </div>
        `;
    } else {
        const taskHtml = activePleno.slice(0, 3).map(pl => {
            const cd = getDeadlineCountdown(pl.deadline);
            return `
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-[11px]">
                            <span class="font-mono font-bold text-slate-800">${escapeHtml(pl.id)}</span>
                            <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded border ${cd.cls}">${cd.text}</span>
                        </div>
                        <p class="text-xs font-medium text-slate-900 mt-0.5">${escapeHtml(pl.isi)}</p>
                        <p class="text-[11px] text-slate-500">Pelaksana: ${escapeHtml(pl.pelaksana)} • ${escapeHtml(pl.sidang)}</p>
                    </div>
                    <button type="button" onclick="openCompletePlenoModal('${pl.id}')" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold shrink-0">Lapor Progres</button>
                </div>
            `;
        }).join('') || `<p class="text-xs text-emerald-700 font-medium py-2">Seluruh instruksi keputusan pleno pada TA ${ta} telah tuntas dilaksanakan.</p>`;

        container.innerHTML = `
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
                <div>
                    <h2 class="font-bold text-slate-900">Ruang Kerja Staf Pelaksana — Instruksi Pimpinan (TA ${ta})</h2>
                    <p class="text-xs text-slate-500 mt-1"><span class="font-semibold text-emerald-800">User • Staf Pelaksana (${escapeHtml(activeEmail)})</span> • Terdapat <strong>${activePleno.length} instruksi pleno aktif</strong> untuk ditindaklanjuti sesuai arahan pimpinan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="switchTab('pleno')" class="px-3 py-1.5 rounded-lg bg-[#881337] hover:bg-[#700F2D] text-white text-xs font-semibold">Buka Daftar Instruksi (${activePleno.length})</button>
                    <button type="button" onclick="switchTab('program')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Lihat Program Kerja</button>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-100"><strong class="text-slate-800">Instruksi Pleno Memerlukan Laporan Tindak Lanjut</strong><button type="button" onclick="switchTab('pleno')" class="text-[11px] font-semibold text-rose-800 hover:underline">Lihat Semua</button></div>
                <div class="divide-y divide-slate-200/80">${taskHtml}</div>
            </div>
        `;
    }
    safeCreateIcons();
}

function changeRole() {
    const role = getActiveRole();
    localStorage.setItem('sekata_pro_role', role);

    const roleCfg = ROLE_META[role] || ROLE_META.Master;
    document.getElementById('roleIndicator').innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-rose-700"></span><span>${roleCfg.label}</span>`;

    const activeEmail = localStorage.getItem('sekata_pro_email') || `${role.toLowerCase()}@bojonegoro.bawaslu.go.id`;
    const authMode = localStorage.getItem('sekata_auth_mode') === 'server' ? 'Server' : 'Lokal';
    const roleLabelEl = document.getElementById('activeUserRoleLabel');
    const emailEl = document.getElementById('activeUserEmail');
    const modeEl = document.getElementById('activeAuthModeBadge');
    const navDashLabel = document.getElementById('navDashboardLabel');
    if (roleLabelEl) roleLabelEl.textContent = roleCfg.label;
    if (emailEl) emailEl.textContent = activeEmail;
    if (modeEl) modeEl.textContent = authMode;
    if (navDashLabel) navDashLabel.textContent = roleCfg.navTitle;

    const editable = canManageData(role);
    ['btnAddProgram', 'btnAddRenja', 'btnImportExcel', 'btnAddNotulen', 'btnAddPleno', 'btnAddUser'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('hidden', !editable);
    });

    const tabNavMap = {
        program: 'navProgramBtn',
        renja: 'navRenjaBtn',
        jadwal: 'navJadwalBtn',
        notulen: 'navNotulenBtn',
        pleno: 'navPlenoBtn',
        users: 'navUsersBtn',
        tautan: 'navTautanBtn'
    };
    Object.keys(tabNavMap).forEach(tabKey => {
        const el = document.getElementById(tabNavMap[tabKey]);
        if (el) el.classList.toggle('hidden', !roleCfg.tabs.includes(tabKey));
    });

    if (!roleCfg.tabs.includes(activeTabId)) {
        switchTab('dashboard');
    } else if (activeTabId === 'dashboard') {
        document.getElementById('breadcrumbCurrent').textContent = roleCfg.navTitle;
        document.getElementById('pageTitle').textContent = roleCfg.pageTitle;
    }

    refreshAll();
}

async function handleLogout() {
    ['sekata_pro_role', 'sekata_pro_email', 'sekata_pro_divisi', 'sekata_csrf', 'sekata_auth_mode'].forEach(k => localStorage.removeItem(k));
    try {
        const controller = new AbortController();
        const tid = setTimeout(() => controller.abort(), 1200);
        await fetch('backend/api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'logout' }),
            signal: controller.signal
        });
        clearTimeout(tid);
    } catch (_) {}
    window.location.href = 'login.html';
}

/* ==========================================================================
   CHARTS & DASHBOARD RENDERING
   ========================================================================== */

function renderCharts() {
    if (typeof Chart === 'undefined') return;
    const kurvaCanvas = document.getElementById('kurvaSChart');
    const statusCanvas = document.getElementById('statusChart');
    if (!kurvaCanvas || !statusCanvas) return;

    const ta = getActiveTa();
    const taRenja = renjaData.filter(r => r.ta === ta);
    const totalPagu = taRenja.reduce((a, b) => a + b.pagu, 0);
    const totalSerapan = taRenja.reduce((a, b) => a + b.serapan, 0);
    const currentPct = totalPagu > 0 ? Number(((totalSerapan / totalPagu) * 100).toFixed(1)) : 0;
    const isDark = document.body.classList.contains('dark-mode');
    const gridColor = isDark ? '#1E293B' : '#F1F5F9';
    const tickColor = isDark ? '#94A3B8' : '#475569';

    const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    const targetRpd = [5, 12, 20, 28, 36, 45, 54, 63, 72, 82, 91, 100];
    const aktualSerapan = ta === '2025'
        ? [6, 14, 22, 31, 40, 49, 58, 67, 76, 85, 93, currentPct]
        : [4.2, 10.5, 18.0, 24.5, 31.0, 38.2, 41.0, 42.5, 43.0, 44.0, currentPct, null];

    if (kurvaSChartInst) kurvaSChartInst.destroy();
    kurvaSChartInst = new Chart(kurvaCanvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Target RPD Kumulatif (%)',
                    data: targetRpd,
                    borderColor: '#D97706',
                    borderDash: [5, 5],
                    backgroundColor: 'transparent',
                    tension: 0.3,
                    pointRadius: 3
                },
                {
                    label: 'Realisasi Aktual (%)',
                    data: aktualSerapan,
                    borderColor: '#9F1239',
                    backgroundColor: 'rgba(159, 18, 57, 0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: '#9F1239'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11, family: 'IBM Plex Sans' } } } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10, family: 'IBM Plex Mono' }, callback: v => v + '%' } },
                x: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11, family: 'IBM Plex Sans' } } }
            }
        }
    });

    const statuses = ["BERJALAN", "TERLAKSANA DAN TERSERAP", "TERLAKSANA BELUM TERSERAP", "BELUM TERLAKSANA", "POTENSI GESER"];
    const counts = statuses.map(s => taRenja.filter(r => r.status === s).length);

    if (statusChartInst) statusChartInst.destroy();
    statusChartInst = new Chart(statusCanvas.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: statuses,
            datasets: [{
                data: counts,
                backgroundColor: ['#0284C7', '#059669', '#D97706', '#94A3B8', '#9F1239'],
                borderWidth: 2,
                borderColor: isDark ? '#111827' : '#FFFFFF'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false } } }
    });
}

function renderDashboard() {
    const ta = getActiveTa();
    const taPrograms = programData.filter(p => p.ta === ta);
    const taRenja = renjaData.filter(r => r.ta === ta);
    const taNotulen = notulenData.filter(n => n.ta === ta);
    const taPleno = plenoData.filter(p => p.ta === ta);

    const totalPagu = taRenja.reduce((a, b) => a + b.pagu, 0);
    const totalSerapan = taRenja.reduce((a, b) => a + b.serapan, 0);
    const sisa = totalPagu - totalSerapan;
    const pct = totalPagu > 0 ? ((totalSerapan / totalPagu) * 100).toFixed(1) : '0.0';
    const avgProg = taPrograms.length > 0 ? Math.round(taPrograms.reduce((a, b) => a + Number(b.capaian || 0), 0) / taPrograms.length) : 0;

    const readyLembarCount = taNotulen.filter(n => n.status !== 'MASUK PLENO').length;
    const activePleno = taPleno.filter(p => p.status !== 'SELESAI');

    document.getElementById('kpiPagu').textContent = formatRp(totalPagu);
    document.getElementById('kpiCountKegiatan').textContent = `${taRenja.length} Pos Kegiatan • ${taPrograms.length} Program (TA ${ta})`;
    document.getElementById('kpiSerapan').textContent = formatRp(totalSerapan);
    document.getElementById('kpiProgressBar').style.width = `${Math.min(Number(pct), 100)}%`;
    document.getElementById('kpiPersen').textContent = `${pct}%`;
    document.getElementById('kpiSisa').textContent = formatRp(sisa);
    document.getElementById('kpiProgramAvg').textContent = `Rata-rata capaian program: ${avgProg}%`;
    document.getElementById('kpiPlenoAktif').textContent = `${activePleno.length} Aktif`;
    document.getElementById('kpiLembarReady').textContent = `${readyLembarCount} butir di Lembar Pleno`;

    document.getElementById('badgeNotulen').textContent = readyLembarCount;
    document.getElementById('badgePleno').textContent = activePleno.length;

    const deviasi = taRenja.filter(r => r.status === 'POTENSI GESER' || (r.tanggal && new Date(r.tanggal) < new Date('2026-11-26') && r.serapan === 0));
    const ewBanner = document.getElementById('earlyWarningBanner');
    if (deviasi.length > 0 && ta === '2026') {
        ewBanner.classList.remove('hidden');
        document.getElementById('earlyWarningText').textContent = `Terdapat ${deviasi.length} pos kegiatan (${deviasi.map(d => d.id).join(', ')}) yang melewati jadwal atau berstatus POTENSI GESER dengan serapan Rp 0.`;
    } else {
        ewBanner.classList.add('hidden');
    }

    const totalCount = taRenja.length;
    const statuses = [
        { key: "BERJALAN", color: "#0284C7" },
        { key: "TERLAKSANA DAN TERSERAP", color: "#059669" },
        { key: "TERLAKSANA BELUM TERSERAP", color: "#D97706" },
        { key: "BELUM TERLAKSANA", color: "#94A3B8" },
        { key: "POTENSI GESER", color: "#9F1239" }
    ];
    document.getElementById('statusBreakdownList').innerHTML = statuses.map(s => {
        const cnt = taRenja.filter(r => r.status === s.key).length;
        const pctStatus = totalCount > 0 ? Math.round((cnt / totalCount) * 100) : 0;
        return `
            <div class="flex items-center justify-between text-xs py-1">
                <div class="flex items-center gap-2 min-w-0 pr-2">
                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color:${s.color}"></span>
                    <span class="text-slate-600 truncate">${s.key}</span>
                </div>
                <span class="font-mono font-semibold text-slate-900 shrink-0">${cnt} <span class="text-[10px] font-normal text-slate-400">(${pctStatus}%)</span></span>
            </div>
        `;
    }).join('');

    // Ringkasan Program Kerja pada Dashboard (Flat List)
    document.getElementById('dashboardProgramList').innerHTML = taPrograms.slice(0, 4).map(p => `
        <div class="py-2.5 first:pt-0 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="font-mono text-[11px] font-semibold text-rose-900">${escapeHtml(p.id)} • ${escapeHtml(p.pj)}</p>
                <p class="text-xs font-medium text-slate-900 truncate">${escapeHtml(p.nama)}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#881337] rounded-full" style="width:${Math.min(p.capaian, 100)}%"></div>
                </div>
                <span class="font-mono text-xs font-bold text-slate-800 w-9 text-right">${p.capaian}%</span>
            </div>
        </div>
    `).join('') || `<p class="text-xs text-slate-400 py-2">Belum ada program kerja pada TA ${ta}.</p>`;

    // Kontrol Tahapan Pencairan SPJ -> SP2D
    const sp2dCount = taRenja.filter(r => r.tahap === 'Cair SP2D').length;
    const compliancePct = totalCount > 0 ? Math.round((sp2dCount / totalCount) * 100) : 0;
    document.getElementById('anggaranCompliancePill').textContent = `Tertib SP2D: ${sp2dCount}/${totalCount} Pos (${compliancePct}%)`;

    const tahapSteps = ["Belum Diajukan", "Pengajuan SPJ", "Verifikasi BPP", "Terbit SPM", "Cair SP2D"];
    document.getElementById('tahapPencairanSummary').innerHTML = tahapSteps.map(th => {
        const cnt = taRenja.filter(r => (r.tahap || "Belum Diajukan") === th).length;
        const pctTh = totalCount > 0 ? Math.round((cnt / totalCount) * 100) : 0;
        return `
            <div class="flex items-center justify-between gap-2 text-xs">
                <span class="px-2 py-0.5 rounded text-[11px] ${getTahapBadge(th)}">${th}</span>
                <div class="flex items-center gap-2">
                    <div class="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-600 rounded-full" style="width:${pctTh}%"></div>
                    </div>
                    <span class="font-mono text-[11px] font-semibold text-slate-800 w-10 text-right">${cnt} pos</span>
                </div>
            </div>
        `;
    }).join('');

    // Rekap Kelompok Anggaran & Pleno Aktif
    const kelompokList = ["Non-Operasional", "Operasional"];
    document.getElementById('kelompokAnggaranSummary').innerHTML = kelompokList.map(klp => {
        const items = taRenja.filter(r => (r.kelompok || "Non-Operasional") === klp);
        const paguK = items.reduce((a, b) => a + b.pagu, 0);
        const serapK = items.reduce((a, b) => a + b.serapan, 0);
        const pctK = paguK > 0 ? ((serapK / paguK) * 100).toFixed(1) : '0.0';
        return `
            <div class="py-2.5 first:pt-0">
                <div class="flex justify-between items-center text-xs mb-1">
                    <span class="font-bold text-slate-800">Anggaran ${klp}</span>
                    <span class="font-mono font-semibold text-slate-700">${pctK}%</span>
                </div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mb-1.5">
                    <div class="h-full bg-[#881337] rounded-full" style="width: ${Math.min(Number(pctK), 100)}%"></div>
                </div>
                <div class="flex justify-between text-[11px] text-slate-500 font-mono">
                    <span>Serapan: ${formatRp(serapK)}</span>
                    <span>Pagu: ${formatRp(paguK)}</span>
                </div>
            </div>
        `;
    }).join('');

    document.getElementById('dashboardPlenoList').innerHTML = activePleno.slice(0, 2).map(p => `
        <div class="py-2 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="font-mono font-semibold text-[11px] text-slate-800">${escapeHtml(p.id)} • ${escapeHtml(p.pelaksana)}</span>
                <p class="text-xs text-slate-700 truncate">${escapeHtml(p.isi)}</p>
            </div>
            <span class="font-mono text-[10px] font-semibold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded shrink-0">${escapeHtml(p.deadline)}</span>
        </div>
    `).join('') || `<p class="text-xs text-slate-400">Seluruh tindak lanjut pleno telah selesai.</p>`;

    renderCharts();
    renderRoleWorkspace();
}

/* ==========================================================================
   DIMENSI 1: PROGRAM KERJA KELEMBAGAAN
   ========================================================================== */

function renderPrograms() {
    const ta = getActiveTa();
    const editable = canManageData(getActiveRole());
    const items = programData.filter(p => p.ta === ta);
    const grid = document.getElementById('programCardsGrid');

    const filterSel = document.getElementById('filterProgramRenja');
    const modalSel = document.getElementById('inputProgramId');
    if (filterSel) {
        const prev = filterSel.value;
        filterSel.innerHTML = `<option value="ALL">Semua Program</option>` +
            items.map(p => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.id)} — ${escapeHtml(p.nama)}</option>`).join('');
        if ([...filterSel.options].some(o => o.value === prev)) filterSel.value = prev;
    }
    if (modalSel) {
        modalSel.innerHTML = `<option value="">-- Tanpa Tautan Program --</option>` +
            items.map(p => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.id)} — ${escapeHtml(p.nama)}</option>`).join('');
    }

    if (items.length === 0) {
        grid.innerHTML = `
            <div class="md:col-span-2 xl:col-span-3 empty-state-box">
                <p class="text-xs font-semibold text-slate-800">Belum ada Program Kerja pada TA ${ta}</p>
                <p class="text-[11px] text-slate-500 mt-1">Tambahkan program strategis kelembagaan untuk mengawal RENJA dan Keputusan Pleno.</p>
            </div>
        `;
        return;
    }

    grid.innerHTML = items.map(p => {
        const linkedCount = renjaData.filter(r => r.ta === ta && r.programId === p.id).length;
        return `
            <div class="bg-white p-5 rounded-xl border border-slate-200/90 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="font-mono text-[11px] font-bold text-rose-900">${escapeHtml(p.id)}</span>
                        <span class="px-2 py-0.5 rounded border text-[10px] font-semibold ${getProgramBadge(p.status)}">${escapeHtml(p.status)}</span>
                    </div>
                    <h3 class="font-bold text-xs text-slate-900 leading-snug">${escapeHtml(p.nama)}</h3>
                    <p class="text-[11px] text-slate-600 mt-1.5"><strong>Target:</strong> ${escapeHtml(p.target)}</p>
                    ${p.ket ? `<p class="text-[11px] text-slate-500 mt-1">${escapeHtml(p.ket)}</p>` : ''}
                </div>

                <div class="space-y-2 pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Capaian Program</span>
                        <span class="font-mono font-bold text-slate-900">${p.capaian}%</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-[#881337] rounded-full" style="width:${Math.min(p.capaian, 100)}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] pt-1">
                        <span class="text-slate-500 truncate pr-2">PJ: <strong class="text-slate-800">${escapeHtml(p.pj)}</strong> • ${linkedCount} RENJA</span>
                        ${editable ? `<button type="button" onclick="openProgramModal('${p.id}')" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 shrink-0">Perbarui</button>` : ''}
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function openProgramModal(editId = null) {
    const prog = editId ? programData.find(p => p.id === editId) : null;
    document.getElementById('modalProgramTitle').textContent = prog ? `Perbarui Program ${prog.id}` : 'Tambah Program Kerja Kelembagaan';
    document.getElementById('progEditId').value = prog ? prog.id : '';
    document.getElementById('progNama').value = prog ? prog.nama : '';
    document.getElementById('progPj').value = prog ? prog.pj : 'Pimpinan Bawaslu Bojonegoro';
    document.getElementById('progStatus').value = prog ? prog.status : 'BERJALAN';
    document.getElementById('progTarget').value = prog ? prog.target : '';
    document.getElementById('progCapaian').value = prog ? prog.capaian : 0;
    document.getElementById('progKet').value = prog ? (prog.ket || '') : '';
    openModal('modalProgram');
}

function saveProgram(e) {
    e.preventDefault();
    const ta = getActiveTa();
    const editId = document.getElementById('progEditId').value;
    const payload = {
        nama: document.getElementById('progNama').value.trim(),
        pj: document.getElementById('progPj').value.trim(),
        status: document.getElementById('progStatus').value,
        target: document.getElementById('progTarget').value.trim(),
        capaian: Math.max(0, Math.min(100, Number(document.getElementById('progCapaian').value || 0))),
        ket: document.getElementById('progKet').value.trim()
    };

    if (editId) {
        const existing = programData.find(p => p.id === editId);
        if (existing) Object.assign(existing, payload);
        showToast(`Program Kerja ${editId} diperbarui.`, "success");
    } else {
        const nextNum = String(programData.length + 1).padStart(2, '0');
        const idBaru = `PRG-${ta}-${nextNum}`;
        programData.push({ id: idBaru, ta, ...payload });
        showToast(`Program Kerja ${idBaru} berhasil ditambahkan.`, "success");
    }

    closeModal('modalProgram');
    e.target.reset();
    persistData();
    refreshAll();
}

/* ==========================================================================
   DIMENSI 2 & 4: RENJA, KONTROL REALISASI SP2D, REVISI POK & JADWAL
   ========================================================================== */

function resetRenjaFilters() {
    document.getElementById('searchRenja').value = '';
    document.getElementById('filterProgramRenja').value = 'ALL';
    document.getElementById('filterStatusRenja').value = 'ALL';
    renderRenjaTable();
}

function renderRenjaTable() {
    const ta = getActiveTa();
    const search = document.getElementById('searchRenja').value.toLowerCase();
    const progF = document.getElementById('filterProgramRenja').value;
    const statusF = document.getElementById('filterStatusRenja').value;
    const editable = canManageData(getActiveRole());

    const rows = renjaData.filter(r => {
        if (r.ta !== ta) return false;
        const matchQ = r.nama.toLowerCase().includes(search) || r.id.toLowerCase().includes(search);
        const matchP = progF === 'ALL' || r.programId === progF;
        const matchS = statusF === 'ALL' || r.status === statusF;
        return matchQ && matchP && matchS;
    });

    const tbody = document.getElementById('renjaTableBody');
    if (rows.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="py-10 px-4">
                    <div class="empty-state-box">
                        <p class="text-xs font-semibold text-slate-800">Tidak ada pos kegiatan RENJA yang sesuai filter</p>
                        <p class="text-[11px] text-slate-500 mt-1">Ubah kata kunci pencarian, pilihan program, atau atur ulang filter untuk menampilkan semua kegiatan TA ${ta}.</p>
                        <button type="button" onclick="resetRenjaFilters()" class="mt-3 px-3.5 py-1.5 rounded-lg bg-[#881337] hover:bg-[#700F2D] text-white text-xs font-semibold">Reset Filter RENJA</button>
                    </div>
                </td>
            </tr>
        `;
    } else {
        tbody.innerHTML = rows.map(item => {
            const sisa = item.pagu - item.serapan;
            const pct = item.pagu > 0 ? ((item.serapan / item.pagu) * 100).toFixed(1) : '0.0';
            const progObj = programData.find(p => p.id === item.programId);
            const tglHtml = item.tanggal
                ? `<span class="font-mono text-slate-700">${escapeHtml(item.tanggal)}</span>`
                : `<span class="inline-block px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-medium">Belum ditentukan</span>`;

            const actionHtml = editable ? `
                <div class="inline-flex items-center gap-1">
                    <button type="button" onclick="openRealisasiModal('${item.id}')" class="px-2 py-1 text-[11px] font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-md">Kontrol</button>
                    <button type="button" onclick="openRevisiPaguModal('${item.id}')" class="px-2 py-1 text-[11px] font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-md" title="Catat Revisi POK">POK</button>
                </div>
            ` : `<span class="text-[11px] text-slate-400">Hanya Baca</span>`;

            const tahapVal = item.tahap || 'Belum Diajukan';
            return `
                <tr class="hover:bg-slate-50/90 transition-colors">
                    <td class="py-3 px-4 font-mono text-[11px] font-semibold text-slate-600 whitespace-nowrap">${escapeHtml(item.id)}</td>
                    <td class="py-3 px-4 max-w-xs">
                        <p class="font-medium text-slate-900">${escapeHtml(item.nama)}</p>
                        ${progObj ? `<p class="text-[10px] font-mono text-rose-800 mt-0.5">${escapeHtml(progObj.id)} • ${escapeHtml(progObj.nama)}</p>` : ''}
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <p class="font-semibold text-slate-800">${escapeHtml(item.kelompok || 'Non-Operasional')}</p>
                        <p class="text-[11px] text-slate-500">${escapeHtml(item.tipe)}</p>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">${tglHtml}</td>
                    <td class="py-3 px-4 text-right font-mono text-slate-800 whitespace-nowrap">${formatRp(item.pagu)}</td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                        <p class="font-mono font-medium text-emerald-700">${formatRp(item.serapan)}</p>
                        <div class="flex items-center justify-end gap-1.5 mt-1">
                            <div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-600 rounded-full" style="width:${Math.min(Number(pct), 100)}%"></div>
                            </div>
                            <span class="font-mono text-[10px] text-slate-500">${pct}%</span>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-right font-mono text-slate-800 whitespace-nowrap">${formatRp(sisa)}</td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] ${getTahapBadge(tahapVal)}">${escapeHtml(tahapVal)}</span>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded border text-[10px] font-semibold ${getStatusBadge(item.status)}">${escapeHtml(item.status)}</span>
                    </td>
                    <td class="py-3 px-4 text-center no-print whitespace-nowrap">${actionHtml}</td>
                </tr>
            `;
        }).join('');
    }

    document.getElementById('revisiPaguHistoryList').innerHTML = revisiPaguData.map(rev => `
        <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="font-mono font-bold text-rose-900">${escapeHtml(rev.nomor)}</span>
                <span class="text-slate-400 mx-1">•</span>
                <span class="font-mono font-semibold text-slate-800">${escapeHtml(rev.renjaId)}</span>
                <p class="text-slate-600 mt-0.5">${escapeHtml(rev.keterangan)}</p>
            </div>
            <div class="text-right font-mono text-[11px] shrink-0">
                <span class="line-through text-slate-400">${formatRp(rev.paguLama)}</span> →
                <strong class="text-slate-900">${formatRp(rev.paguBaru)}</strong>
            </div>
        </div>
    `).join('') || `<p class="text-xs text-slate-400 py-2">Belum ada riwayat pergeseran pagu POK.</p>`;
}

function saveRenja(e) {
    e.preventDefault();
    const ta = getActiveTa();
    const pagu = Number(document.getElementById('inputPagu').value);
    const serapan = Number(document.getElementById('inputSerapan').value);
    if (serapan > pagu) {
        showToast("Validasi Pagu: Nominal serapan tidak boleh melebihi pagu!", "error");
        return;
    }

    const nextNum = String(renjaData.length + 1).padStart(2, '0');
    renjaData.unshift({
        id: `RJ-${ta}-${nextNum}`,
        ta,
        programId: document.getElementById('inputProgramId').value || null,
        nama: document.getElementById('inputNama').value.trim(),
        kelompok: document.getElementById('inputKelompok').value,
        tipe: document.getElementById('inputTipe').value,
        tanggal: document.getElementById('inputTanggal').value || null,
        pagu,
        serapan,
        tahap: document.getElementById('inputTahap').value,
        status: document.getElementById('inputStatus').value
    });

    closeModal('modalRenja');
    e.target.reset();
    persistData();
    refreshAll();
    showToast("Pos kegiatan RENJA baru berhasil ditambahkan.", "success");
}

function openRealisasiModal(id) {
    const item = renjaData.find(r => r.id === id);
    if (!item) return;
    document.getElementById('editRenjaId').value = item.id;
    document.getElementById('editRenjaPagu').value = item.pagu;
    document.getElementById('editRenjaNama').textContent = `${item.id} — ${item.nama}`;
    document.getElementById('editRenjaPaguLabel').textContent = formatRp(item.pagu);
    document.getElementById('editSerapanBaru').value = item.serapan;
    document.getElementById('editTahapBaru').value = item.tahap || 'Belum Diajukan';
    document.getElementById('editStatusBaru').value = item.status;
    openModal('modalRealisasi');
}

function submitRealisasi(e) {
    e.preventDefault();
    const id = document.getElementById('editRenjaId').value;
    const pagu = Number(document.getElementById('editRenjaPagu').value);
    const serapanBaru = Number(document.getElementById('editSerapanBaru').value);

    if (serapanBaru > pagu) {
        showToast(`Validasi Pagu: Nominal serapan (${formatRp(serapanBaru)}) melebihi batas pagu!`, "error");
        return;
    }

    const target = renjaData.find(r => r.id === id);
    if (target) {
        target.serapan = serapanBaru;
        target.tahap = document.getElementById('editTahapBaru').value;
        target.status = document.getElementById('editStatusBaru').value;
    }

    closeModal('modalRealisasi');
    persistData();
    refreshAll();
    showToast(`Realisasi & tahap tertib anggaran ${id} berhasil diperbarui.`, "success");
}

function openRevisiPaguModal(id) {
    const item = renjaData.find(r => r.id === id);
    if (!item) return;
    document.getElementById('revRenjaId').value = item.id;
    document.getElementById('revRenjaNama').textContent = `${item.id} — ${item.nama}`;
    document.getElementById('revPaguSekarang').textContent = `Pagu Saat Ini: ${formatRp(item.pagu)} (Terserap: ${formatRp(item.serapan)})`;
    document.getElementById('revPaguBaru').value = item.pagu;
    openModal('modalRevisiPagu');
}

function submitRevisiPagu(e) {
    e.preventDefault();
    const id = document.getElementById('revRenjaId').value;
    const item = renjaData.find(r => r.id === id);
    const paguBaru = Number(document.getElementById('revPaguBaru').value);
    if (!item || paguBaru < item.serapan) {
        showToast("Pagu revisi tidak boleh lebih kecil dari realisasi yang sudah terserap!", "error");
        return;
    }
    revisiPaguData.unshift({
        nomor: document.getElementById('revNomor').value.trim(),
        renjaId: item.id,
        paguLama: item.pagu,
        paguBaru,
        keterangan: document.getElementById('revKeterangan').value.trim(),
        waktu: new Date().toISOString().slice(0, 10)
    });
    item.pagu = paguBaru;
    closeModal('modalRevisiPagu');
    e.target.reset();
    persistData();
    refreshAll();
    showToast("Revisi pagu POK & riwayat pergeseran berhasil dicatat.", "success");
}

function renderJadwal() {
    const ta = getActiveTa();
    const taRenja = renjaData.filter(r => r.ta === ta);
    const scheduled = taRenja.filter(r => r.tanggal !== null);
    const unscheduled = taRenja.filter(r => r.tanggal === null);

    document.getElementById('scheduledEventsList').innerHTML = scheduled.map(ev => {
        const progObj = programData.find(p => p.id === ev.programId);
        return `
            <div class="py-3 first:pt-0 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition-colors">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="px-3 py-2 rounded-lg bg-rose-950 text-white text-center shrink-0">
                        <span class="block font-mono text-[10px] text-amber-300">${escapeHtml(ev.tanggal.slice(0,7))}</span>
                        <span class="block font-mono font-bold text-sm leading-tight">${escapeHtml(ev.tanggal.slice(8,10))}</span>
                    </div>
                    <div class="min-w-0">
                        <h4 class="font-semibold text-xs text-slate-900 truncate">${escapeHtml(ev.nama)}</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(ev.kelompok)} • ${escapeHtml(ev.tipe)}${progObj ? ` • ${escapeHtml(progObj.id)}` : ''}</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded border text-[10px] font-semibold shrink-0 ${getStatusBadge(ev.status)}">${escapeHtml(ev.status)}</span>
            </div>
        `;
    }).join('') || `<div class="empty-state-box"><p class="text-xs text-slate-500">Belum ada kegiatan terjadwal pada Tahun Anggaran ${ta}.</p></div>`;

    document.getElementById('unscheduledEventsList').innerHTML = unscheduled.map(ev => `
        <div class="py-2.5 first:pt-0">
            <div class="flex items-center justify-between text-[10px] mb-1">
                <span class="font-mono font-bold text-amber-900">${escapeHtml(ev.id)}</span>
                <span class="text-amber-800 font-semibold">${escapeHtml(ev.kelompok)}</span>
            </div>
            <p class="text-xs font-medium text-slate-800">${escapeHtml(ev.nama)}</p>
        </div>
    `).join('') || `<p class="text-xs text-emerald-700 font-medium">Seluruh kegiatan TA ${ta} sudah memiliki tanggal definitif.</p>`;
}

/* ==========================================================================
   DIMENSI 3: NOTULEN -> LEMBAR PLENO -> KEPUTUSAN PLENO
   ========================================================================== */

function renderNotulenLembarPleno() {
    const ta = getActiveTa();
    const editable = canManageData(getActiveRole());
    const items = notulenData.filter(n => n.ta === ta);

    const dicatatCount = items.filter(n => n.status === 'DICATAT NOTULEN').length;
    const terhimpunCount = items.filter(n => n.status === 'TERHIMPUN LEMBAR PLENO').length;
    const masukCount = items.filter(n => n.status === 'MASUK PLENO').length;

    document.getElementById('stepCountNotulen').textContent = items.length;
    document.getElementById('stepCountLembar').textContent = dicatatCount + terhimpunCount;
    document.getElementById('stepCountPleno').textContent = masukCount;

    const container = document.getElementById('notulenListContainer');
    if (items.length === 0) {
        container.innerHTML = `
            <div class="md:col-span-2 empty-state-box">
                <p class="text-xs font-semibold text-slate-800">Belum ada catatan notulen pada TA ${ta}</p>
                <p class="text-[11px] text-slate-500 mt-1">Notulen mencatat ini usulan siapa, lalu menghimpunnya dalam Lembar Pleno.</p>
            </div>
        `;
        return;
    }

    const badgeMap = {
        "DICATAT NOTULEN": "bg-slate-100 text-slate-700 border-slate-300",
        "TERHIMPUN LEMBAR PLENO": "bg-amber-50 text-amber-800 border-amber-300",
        "MASUK PLENO": "bg-emerald-50 text-emerald-700 border-emerald-200"
    };

    container.innerHTML = items.map(n => {
        const isMasuk = n.status === 'MASUK PLENO';
        const isDraft = n.status === 'DICATAT NOTULEN';
        return `
            <div class="bg-white p-5 rounded-xl border border-slate-200/90 flex flex-col justify-between gap-3">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-mono font-bold text-slate-800">${escapeHtml(n.id)} <span class="font-normal text-slate-400">• ${escapeHtml(n.nomorLembar)}</span></span>
                        <span class="px-2 py-0.5 rounded border text-[10px] font-semibold ${badgeMap[n.status] || badgeMap['DICATAT NOTULEN']}">${escapeHtml(n.status)}</span>
                    </div>
                    <p class="text-[11px] font-semibold text-rose-900">Usulan: ${escapeHtml(n.pengusul)} (${escapeHtml(n.jabatan)})</p>
                    <h3 class="font-bold text-xs text-slate-900 leading-snug">${escapeHtml(n.pokok)}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">${escapeHtml(n.catatan)}</p>
                </div>
                ${editable && !isMasuk ? `
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                        ${isDraft ? `<button type="button" onclick="himpunKeLembarPleno('${n.id}')" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-semibold">Himpun ke Lembar Pleno</button>` : ''}
                        <button type="button" onclick="openPromoteToPlenoModal('${n.id}')" class="px-2.5 py-1 rounded bg-[#881337] hover:bg-[#700F2D] text-white text-[11px] font-semibold">Masukkan ke Pleno →</button>
                    </div>
                ` : ''}
            </div>
        `;
    }).join('');
}

function saveNotulen(e) {
    e.preventDefault();
    const ta = getActiveTa();
    const nextNum = String(notulenData.length + 1).padStart(2, '0');
    notulenData.unshift({
        id: `NTL-${ta}-${nextNum}`,
        ta,
        nomorLembar: document.getElementById('ntlNomorLembar').value.trim(),
        tanggalCatat: new Date().toISOString().slice(0, 10),
        pengusul: document.getElementById('ntlPengusul').value.trim(),
        jabatan: document.getElementById('ntlJabatan').value.trim(),
        pokok: document.getElementById('ntlPokok').value.trim(),
        catatan: document.getElementById('ntlCatatan').value.trim(),
        status: document.getElementById('ntlStatus').value
    });
    closeModal('modalNotulen');
    e.target.reset();
    persistData();
    refreshAll();
    showToast("Catatan notulen (pengusul & pokok bahasan) berhasil disimpan.", "success");
}

function himpunKeLembarPleno(id) {
    const item = notulenData.find(n => n.id === id);
    if (!item) return;
    item.status = 'TERHIMPUN LEMBAR PLENO';
    persistData();
    refreshAll();
    showToast(`${item.id} dihimpun ke dalam Lembar Pleno.`, "info");
}

function openLembarPlenoPreview() {
    const ta = getActiveTa();
    const items = notulenData.filter(n => n.ta === ta && n.status !== 'MASUK PLENO');
    const allItems = items.length > 0 ? items : notulenData.filter(n => n.ta === ta);
    const todayStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    const editable = canManageData(getActiveRole());

    const rowsHtml = allItems.map((n, idx) => `
        <tr>
            <td style="border:1px solid #334155; padding:6px; text-align:center;">${idx + 1}</td>
            <td style="border:1px solid #334155; padding:6px;"><strong>${escapeHtml(n.pengusul)}</strong><br><small>${escapeHtml(n.jabatan)}</small></td>
            <td style="border:1px solid #334155; padding:6px;"><strong>${escapeHtml(n.pokok)}</strong><br>${escapeHtml(n.catatan)}</td>
            <td style="border:1px solid #334155; padding:6px; text-align:center;">${escapeHtml(n.nomorLembar)}</td>
            <td style="border:1px solid #334155; padding:6px; text-align:center;">${escapeHtml(n.status)}</td>
        </tr>
    `).join('');

    document.getElementById('lembarPlenoContent').innerHTML = `
        <div id="lembarPlenoPrintableArea" class="space-y-4">
            <div class="border-b-2 border-slate-900 pb-3 text-center">
                <p class="font-bold uppercase text-sm">Badan Pengawas Pemilihan Umum Kabupaten Bojonegoro</p>
                <p class="font-bold uppercase underline text-sm mt-1">LEMBAR PLENO TERPADU (HIMPUNAN CATATAN NOTULEN)</p>
                <p class="text-[11px] text-slate-600 mt-0.5">Tanggal Kompilasi: ${todayStr} • Tahun Anggaran ${ta}</p>
            </div>
            <table style="width:100%; border-collapse:collapse; font-size:11px;">
                <thead>
                    <tr style="background:#F1F5F9;">
                        <th style="border:1px solid #334155; padding:6px;">No</th>
                        <th style="border:1px solid #334155; padding:6px;">Usulan Dari Siapa</th>
                        <th style="border:1px solid #334155; padding:6px;">Pokok Bahasan &amp; Catatan Notulen</th>
                        <th style="border:1px solid #334155; padding:6px;">Lembar Pleno</th>
                        <th style="border:1px solid #334155; padding:6px;">Status</th>
                    </tr>
                </thead>
                <tbody>${rowsHtml || `<tr><td colspan="5" style="border:1px solid #334155; padding:12px; text-align:center;">Belum ada butir catatan notulen.</td></tr>`}</tbody>
            </table>
        </div>
        ${editable && items.length > 0 ? `
            <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                <span class="text-[11px] text-slate-500">Terdapat <strong>${items.length} butir</strong> pada Lembar Pleno yang siap dimasukkan ke Keputusan Pleno.</span>
                <button type="button" onclick="closeModal('modalLembarPlenoPreview'); openPromoteToPlenoModal('${items[0].id}')" class="px-3.5 py-1.5 rounded-lg bg-[#881337] hover:bg-[#700F2D] text-white text-xs font-semibold">
                    Masukkan Butir Pertama ke Pleno →
                </button>
            </div>
        ` : ''}
    `;
    openModal('modalLembarPlenoPreview');
}

function downloadLembarPlenoDoc() {
    const content = document.getElementById('lembarPlenoPrintableArea').innerHTML;
    const html = `<html><head><meta charset='utf-8'></head><body style="font-family:'Bookman Old Style','Times New Roman',serif;font-size:11pt;">${content}</body></html>`;
    const blob = new Blob(['\ufeff', html], { type: 'application/msword' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `Lembar_Pleno_Bawaslu_Bojonegoro_${getActiveTa()}.doc`;
    link.click();
    URL.revokeObjectURL(url);
    showToast("Berkas Lembar Pleno (.DOC) berhasil diunduh.", "success");
}

function populatePelaksanaDropdown() {
    const sel = document.getElementById('plenoPelaksana');
    if (!sel) return;
    const activeStaff = usersData.filter(u => u.aktif);
    sel.innerHTML = activeStaff.map(u => `<option value="${escapeHtml(u.nama)}">${escapeHtml(u.nama)} (${escapeHtml(u.role)})</option>`).join('');
}

function openPlenoModal() {
    populatePelaksanaDropdown();
    document.getElementById('plenoSourceNotulenId').value = '';
    document.getElementById('plenoAsalUsulan').value = 'Arahan Langsung Pimpinan';
    document.getElementById('plenoIsi').value = '';
    openModal('modalPleno');
}

function openPromoteToPlenoModal(notulenId) {
    const n = notulenData.find(item => item.id === notulenId);
    if (!n) return;
    populatePelaksanaDropdown();
    document.getElementById('plenoSourceNotulenId').value = n.id;
    document.getElementById('plenoSidang').value = n.nomorLembar.replace('Lembar Pleno', 'Pleno Rutin');
    document.getElementById('plenoAsalUsulan').value = `${n.pengusul} (${n.jabatan})`;
    document.getElementById('plenoIsi').value = `${n.pokok} — ${n.catatan}`;
    openModal('modalPleno');
}

function savePleno(e) {
    e.preventDefault();
    const ta = getActiveTa();
    const sourceNotulenId = document.getElementById('plenoSourceNotulenId').value || null;
    const nextNum = String(plenoData.length + 1).padStart(2, '0');
    const idBaru = `PL-${ta}-${nextNum}`;

    if (sourceNotulenId) {
        const n = notulenData.find(item => item.id === sourceNotulenId);
        if (n) n.status = 'MASUK PLENO';
    }

    plenoData.unshift({
        id: idBaru,
        ta,
        notulenId: sourceNotulenId,
        asalUsulan: document.getElementById('plenoAsalUsulan').value.trim(),
        sidang: document.getElementById('plenoSidang').value.trim(),
        tanggalRapat: new Date().toISOString().slice(0, 10),
        isi: document.getElementById('plenoIsi').value.trim(),
        pelaksana: document.getElementById('plenoPelaksana').value,
        deadline: document.getElementById('plenoDeadline').value,
        status: "PROSES",
        buktiNama: null,
        buktiDataUrl: null,
        catatanSelesai: ""
    });

    closeModal('modalPleno');
    e.target.reset();
    persistData();
    refreshAll();
    showToast(`Keputusan Pleno ${idBaru} resmi ditetapkan ke dalam register.`, "success");
}

function renderPleno() {
    const ta = getActiveTa();
    const stF = document.getElementById('filterStatusPleno')?.value || 'ALL';
    const items = plenoData.filter(p => p.ta === ta && (stF === 'ALL' || p.status === stF));
    const container = document.getElementById('plenoCardsContainer');

    if (items.length === 0) {
        container.innerHTML = `
            <div class="md:col-span-2 empty-state-box">
                <p class="text-xs font-semibold text-slate-800">Tidak ada register keputusan pleno pada filter ini</p>
                <p class="text-[11px] text-slate-500 mt-1">Masukkan butir dari Lembar Pleno atau tetapkan keputusan rapat pleno.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = items.map(pl => {
        const isDone = pl.status === 'SELESAI';
        const cd = getDeadlineCountdown(pl.deadline);
        const buktiBtn = pl.buktiNama ? `
            <button type="button" onclick="openDocumentPreview('Bukti Tindak Lanjut — ${escapeHtml(pl.id)}', '${escapeHtml(pl.buktiNama)}', '${pl.buktiDataUrl}')"
                class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-semibold">
                <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                Lihat Bukti (${escapeHtml(pl.buktiNama)})
            </button>
        ` : '';

        return `
            <div class="bg-white p-5 rounded-xl border ${isDone ? 'border-emerald-200' : 'border-slate-200/90'} flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-mono font-bold text-slate-900">${escapeHtml(pl.id)} <span class="font-normal text-slate-400">• ${escapeHtml(pl.tanggalRapat)}</span></span>
                        <div class="flex items-center gap-1.5">
                            ${!isDone ? `<span class="font-mono text-[10px] font-semibold px-2 py-0.5 rounded border ${cd.cls}">${cd.text}</span>` : ''}
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold border ${isDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">${escapeHtml(pl.status)}</span>
                        </div>
                    </div>
                    <p class="text-[11px] font-semibold text-rose-900 mb-1">${escapeHtml(pl.sidang || 'Pleno Rutin')}</p>
                    ${pl.asalUsulan ? `<p class="text-[11px] text-slate-500 mb-2">Asal Usulan: <strong class="text-slate-700">${escapeHtml(pl.asalUsulan)}</strong></p>` : ''}
                    <p class="text-xs font-medium text-slate-800 leading-relaxed">${escapeHtml(pl.isi)}</p>
                    ${pl.catatanSelesai ? `<p class="text-[11px] text-slate-500 mt-2 italic">Hasil: "${escapeHtml(pl.catatanSelesai)}"</p>` : ''}
                    ${buktiBtn}
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs no-print">
                    <div>
                        <p class="text-slate-600">Pelaksana: <strong class="text-slate-900">${escapeHtml(pl.pelaksana)}</strong></p>
                        <p class="font-mono text-[11px] text-rose-700 mt-0.5">Tenggat: ${escapeHtml(pl.deadline)}</p>
                    </div>
                    ${!isDone ? `
                        <button type="button" onclick="openCompletePlenoModal('${pl.id}')" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold transition-colors">
                            Lapor Progres / Selesai
                        </button>
                    ` : `<span class="text-emerald-700 font-semibold text-xs">Tuntas Terverifikasi</span>`}
                </div>
            </div>
        `;
    }).join('');
    safeCreateIcons();
}

function openCompletePlenoModal(id) {
    const item = plenoData.find(p => p.id === id);
    if (!item) return;
    document.getElementById('completePlenoId').value = item.id;
    document.getElementById('completePlenoLabel').textContent = `${item.id} — Pelaksana: ${item.pelaksana}`;
    document.getElementById('completePlenoStatus').value = 'SELESAI';
    document.getElementById('completePlenoCatatan').value = item.catatanSelesai || '';
    openModal('modalCompletePleno');
}

function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        if (!file) { resolve(null); return; }
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

async function submitCompletePleno(e) {
    e.preventDefault();
    const id = document.getElementById('completePlenoId').value;
    const item = plenoData.find(p => p.id === id);
    const statusBaru = document.getElementById('completePlenoStatus').value;
    const catatan = document.getElementById('completePlenoCatatan').value.trim();
    const fileObj = document.getElementById('completePlenoFile').files[0];
    const dataUrl = await readFileAsDataUrl(fileObj);

    if (item) {
        item.status = statusBaru;
        item.catatanSelesai = catatan;
        if (fileObj) {
            item.buktiNama = fileObj.name;
            item.buktiDataUrl = dataUrl;
        }
    }

    closeModal('modalCompletePleno');
    e.target.reset();
    persistData();
    refreshAll();
    showToast(`Tindak lanjut ${id} diperbarui (${statusBaru}).`, "success");
}

function openBeritaAcaraPleno() {
    const ta = getActiveTa();
    const taPleno = plenoData.filter(p => p.ta === ta);
    const todayStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    const rowsHtml = taPleno.map((p, i) => `
        <tr>
            <td style="border:1px solid #334155; padding:6px; text-align:center;">${i + 1}</td>
            <td style="border:1px solid #334155; padding:6px;">${escapeHtml(p.sidang)}<br><small>${escapeHtml(p.tanggalRapat)}</small></td>
            <td style="border:1px solid #334155; padding:6px;">${escapeHtml(p.asalUsulan || '-')}</td>
            <td style="border:1px solid #334155; padding:6px;">${escapeHtml(p.isi)}</td>
            <td style="border:1px solid #334155; padding:6px;">${escapeHtml(p.pelaksana)}<br><small>Tenggat: ${escapeHtml(p.deadline)}</small></td>
            <td style="border:1px solid #334155; padding:6px; text-align:center;"><strong>${escapeHtml(p.status)}</strong></td>
        </tr>
    `).join('');

    document.getElementById('beritaAcaraContent').innerHTML = `
        <div id="baPrintableArea" class="space-y-4">
            <div class="text-center border-b-2 border-slate-900 pb-3">
                <p class="font-bold uppercase text-sm">Badan Pengawas Pemilihan Umum Kabupaten Bojonegoro</p>
                <p class="font-bold uppercase underline text-sm mt-1">BERITA ACARA KEPUTUSAN RAPAT PLENO</p>
                <p class="text-[11px] text-slate-600 mt-0.5">Nomor Agenda: BA-PLENO/BWS-BJN/${ta} • Tanggal: ${todayStr}</p>
            </div>
            <p>Berdasarkan catatan notulen pada Lembar Pleno dan hasil musyawarah pimpinan Bawaslu Kabupaten Bojonegoro Tahun Anggaran ${ta}, telah ditetapkan keputusan rapat pleno sebagai instruksi pelaksanaan tugas berikut:</p>
            <table style="width:100%; border-collapse:collapse; font-size:11px;">
                <thead>
                    <tr style="background:#F1F5F9;">
                        <th style="border:1px solid #334155; padding:6px;">No</th>
                        <th style="border:1px solid #334155; padding:6px;">Sidang &amp; Tanggal</th>
                        <th style="border:1px solid #334155; padding:6px;">Usulan Dari</th>
                        <th style="border:1px solid #334155; padding:6px;">Isi Keputusan / Instruksi</th>
                        <th style="border:1px solid #334155; padding:6px;">Pelaksana &amp; Tenggat</th>
                        <th style="border:1px solid #334155; padding:6px;">Status</th>
                    </tr>
                </thead>
                <tbody>${rowsHtml || `<tr><td colspan="6" style="border:1px solid #334155; padding:12px; text-align:center;">Belum ada register keputusan pleno.</td></tr>`}</tbody>
            </table>
            <div class="grid grid-cols-2 gap-6 pt-8 text-center">
                <div>
                    <p>Notulen / Administrator</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">( ........................................... )</p>
                </div>
                <div>
                    <p>Bojonegoro, ${todayStr}</p>
                    <p>Ketua Bawaslu Kab. Bojonegoro</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">( ........................................... )</p>
                </div>
            </div>
        </div>
    `;
    openModal('modalBeritaAcara');
}

function downloadBeritaAcaraDoc() {
    const content = document.getElementById('baPrintableArea').innerHTML;
    const html = `<html><head><meta charset='utf-8'></head><body style="font-family:'Bookman Old Style','Times New Roman',serif;font-size:12pt;">${content}</body></html>`;
    const blob = new Blob(['\ufeff', html], { type: 'application/msword' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `Berita_Acara_Pleno_Bawaslu_Bojonegoro_${getActiveTa()}.doc`;
    link.click();
    URL.revokeObjectURL(url);
    showToast("File Berita Acara Rapat Pleno (.DOC) berhasil diunduh.", "success");
}

/* ==========================================================================
   MANAJEMEN PENGGUNA (MASTER / ADMIN [1 AKTIF] / USER)
   ========================================================================== */

function renderUsers() {
    const editable = canManageData(getActiveRole());
    const roleBadge = {
        Master: "bg-rose-50 text-rose-900 border-rose-200",
        Admin: "bg-slate-900 text-amber-300 border-slate-800",
        User: "bg-emerald-50 text-emerald-800 border-emerald-200"
    };
    document.getElementById('usersTableBody').innerHTML = usersData.map(u => `
        <tr class="hover:bg-slate-50/80">
            <td class="py-3 px-4">
                <p class="font-bold text-slate-900">${escapeHtml(u.nama)}</p>
                <p class="font-mono text-[11px] text-slate-500">NIP. ${escapeHtml(u.nip || '-')}</p>
            </td>
            <td class="py-3 px-4 text-slate-700">${escapeHtml(u.jabatan)}</td>
            <td class="py-3 px-4 font-mono text-[11px] text-rose-900">${escapeHtml(u.email)}</td>
            <td class="py-3 px-4">
                <span class="px-2 py-0.5 rounded border text-[10px] font-bold ${roleBadge[u.role] || roleBadge.User}">${escapeHtml(u.role)}</span>
            </td>
            <td class="py-3 px-4">
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold border ${u.aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'}">
                    ${u.aktif ? 'AKTIF' : 'NONAKTIF'}
                </span>
            </td>
            <td class="py-3 px-4 text-center">
                ${editable ? `<button type="button" onclick="toggleUserActive(${u.id})" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-100 text-[11px] font-semibold text-slate-700">${u.aktif ? 'Nonaktifkan' : 'Aktifkan'}</button>` : '-'}
            </td>
        </tr>
    `).join('');
}

function saveUser(e) {
    e.preventDefault();
    const role = document.getElementById('userRole').value;
    if (role === 'Admin' && usersData.some(u => u.role === 'Admin' && u.aktif)) {
        showToast("Ketentuan kelembagaan: Administrator hanya 1 orang aktif. Nonaktifkan Admin lama terlebih dahulu.", "error");
        return;
    }
    usersData.push({
        id: usersData.length + 1,
        nip: document.getElementById('userNip').value.trim(),
        nama: document.getElementById('userNama').value.trim(),
        jabatan: document.getElementById('userJabatan').value.trim(),
        email: document.getElementById('userEmail').value.trim(),
        role,
        aktif: true
    });
    closeModal('modalUser');
    e.target.reset();
    persistData();
    renderUsers();
    showToast("Akun baru berhasil ditambahkan.", "success");
}

function toggleUserActive(id) {
    const u = usersData.find(item => item.id === id);
    if (!u) return;
    if (!u.aktif && u.role === 'Admin' && usersData.some(x => x.role === 'Admin' && x.aktif && x.id !== u.id)) {
        showToast("Hanya boleh ada 1 akun Administrator aktif.", "error");
        return;
    }
    u.aktif = !u.aktif;
    persistData();
    renderUsers();
    showToast(`Status akun ${u.nama} diperbarui.`, "info");
}

/* ==========================================================================
   EXPORT, IMPORT, PRINT QR & BACKUP
   ========================================================================== */

function printOfficialReport(title) {
    const ta = getActiveTa();
    const taRenja = renjaData.filter(r => r.ta === ta);
    document.getElementById('printReportTitle').textContent = `${title} — TA ${ta}`;
    const now = new Date();
    const nowStr = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    const timeCode = now.toISOString().replace(/[-:T.Z]/g, '').slice(0, 14);
    const totalPagu = taRenja.reduce((a, b) => a + b.pagu, 0);
    const totalSerapan = taRenja.reduce((a, b) => a + b.serapan, 0);
    const docHash = `BWS-BJN-${timeCode}`;

    document.getElementById('printTimestamp').textContent = `Dicetak: ${nowStr}`;
    document.getElementById('printDateSign').textContent = `Bojonegoro, ${nowStr}`;
    document.getElementById('printQrHash').textContent = `ID: ${docHash}`;

    const verifyUrl = `${window.location.origin}${window.location.pathname.replace('index.html', '')}verifikasi.html?id=${docHash}&ta=${ta}&pagu=${totalPagu}&serapan=${totalSerapan}`;
    const qrContainer = document.getElementById('printQrCode');
    qrContainer.innerHTML = "";
    if (typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, { text: verifyUrl, width: 72, height: 72 });
    }
    setTimeout(() => window.print(), 150);
}

function openDocumentPreview(title, subtitle, dataUrl) {
    document.getElementById('previewDocTitle').textContent = title;
    document.getElementById('previewDocSubtitle').textContent = subtitle;
    const body = document.getElementById('previewDocBody');

    if (dataUrl && dataUrl.startsWith("data:image/")) {
        body.innerHTML = `<img src="${dataUrl}" alt="Lampiran Bukti" class="max-h-[65vh] rounded shadow-sm object-contain">`;
    } else if (dataUrl && dataUrl.startsWith("data:application/pdf")) {
        body.innerHTML = `<iframe src="${dataUrl}" title="Pratinjau PDF" class="w-full h-[65vh] rounded border border-slate-300"></iframe>`;
    } else {
        body.innerHTML = `<p class="text-xs text-slate-500">Berkas lampiran tersimpan: <code>${escapeHtml(subtitle)}</code></p>`;
    }
    openModal('modalPreviewDoc');
}

function handleExcelUpload(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wb = XLSX.read(new Uint8Array(e.target.result), { type: 'array' });
        const rows = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]]);
        if (rows.length === 0) {
            showToast("Berkas spreadsheet tidak memiliki baris data.", "error");
            return;
        }
        let count = 0;
        const ta = getActiveTa();
        rows.forEach((r, idx) => {
            const rawTgl = r.Tanggal ? String(r.Tanggal).trim() : "";
            const parsedTgl = (!rawTgl || rawTgl.toLowerCase() === "belum") ? null : rawTgl;
            const pagu = Number(r.Pagu || 0);
            const serapan = Math.min(Number(r.Serapan || 0), pagu);
            renjaData.unshift({
                id: r.Kode || `RJ-${ta}-IMP-${idx + 1}`,
                ta,
                programId: r.Program || null,
                nama: r["Nama Kegiatan"] || r.Kegiatan || "Kegiatan RENJA",
                kelompok: r.Kelompok || "Non-Operasional",
                tipe: r.Tipe || "Rapat Biasa",
                tanggal: parsedTgl,
                pagu,
                serapan,
                tahap: r.Tahap || "Belum Diajukan",
                status: (r.Status || "BELUM TERLAKSANA").toUpperCase()
            });
            count++;
        });
        closeModal('modalImport');
        event.target.value = "";
        persistData();
        refreshAll();
        showToast(`Berhasil mengimpor ${count} pos kegiatan dari ${file.name}.`, "success");
    };
    reader.readAsArrayBuffer(file);
}

function exportRenjaExcel() {
    const ta = getActiveTa();
    const taRenja = renjaData.filter(r => r.ta === ta);
    const data = taRenja.map(item => ({
        "Tahun Anggaran": ta,
        "Kode": item.id,
        "Program": item.programId || "-",
        "Nama Kegiatan": item.nama,
        "Kelompok Anggaran": item.kelompok || "Non-Operasional",
        "Tipe Kegiatan": item.tipe,
        "Tanggal": item.tanggal || "Belum ditentukan",
        "Pagu (Rp)": item.pagu,
        "Serapan (Rp)": item.serapan,
        "Sisa Anggaran (Rp)": item.pagu - item.serapan,
        "Persentase (%)": item.pagu > 0 ? Number(((item.serapan / item.pagu) * 100).toFixed(2)) : 0,
        "Tahap Tertib Anggaran": item.tahap || "Belum Diajukan",
        "Status": item.status
    }));
    const ws = XLSX.utils.json_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, `RENJA_${ta}`);
    XLSX.writeFile(wb, `Rekap_SEKATA_RENJA_${ta}.xlsx`);
    showToast("Berkas Excel rekapitulasi RENJA berhasil diunduh.", "success");
}

function downloadTemplateExcel() {
    const sample = [
        { "Kode": "RJ-2026-10", "Program": "PRG-2026-01", "Nama Kegiatan": "Rapat Koordinasi Pengawasan Tahapan", "Kelompok": "Non-Operasional", "Tipe": "Rapat Biasa", "Tanggal": "2026-12-12", "Pagu": 25000000, "Serapan": 10000000, "Tahap": "Terbit SPM", "Status": "BERJALAN" },
        { "Kode": "RJ-2026-11", "Program": "PRG-2026-03", "Nama Kegiatan": "Pemeliharaan Kendaraan Operasional", "Kelompok": "Operasional", "Tipe": "Operasional Rutin", "Tanggal": "belum", "Pagu": 18000000, "Serapan": 0, "Tahap": "Belum Diajukan", "Status": "BELUM TERLAKSANA" }
    ];
    const ws = XLSX.utils.json_to_sheet(sample);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Template_RENJA");
    XLSX.writeFile(wb, "Template_RENJA_SEKATA_Bojonegoro.xlsx");
}

function downloadJsonBackup() {
    const payload = {
        exported_at: new Date().toISOString(),
        instansi: "Bawaslu Kabupaten Bojonegoro",
        version: "v5.0-KONTROL",
        programData,
        renjaData,
        revisiPaguData,
        notulenData,
        plenoData,
        usersData
    };
    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Backup_SEKATA_Bojonegoro_${new Date().toISOString().slice(0, 10)}.json`;
    a.click();
    URL.revokeObjectURL(url);
    showToast("Berkas cadangan sistem (.JSON) berhasil diunduh.", "success");
}

function restoreJsonBackup(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const parsed = JSON.parse(e.target.result);
            if (!parsed.renjaData || !parsed.plenoData) throw new Error("Format tidak valid");
            programData = parsed.programData || INITIAL_PROGRAMS;
            renjaData = parsed.renjaData;
            revisiPaguData = parsed.revisiPaguData || [];
            notulenData = parsed.notulenData || INITIAL_NOTULEN;
            plenoData = parsed.plenoData;
            usersData = parsed.usersData || INITIAL_USERS;
            persistData();
            refreshAll();
            showToast("Data cadangan berhasil dipulihkan!", "success");
        } catch (_) {
            showToast("Gagal memulihkan data: berkas JSON tidak sesuai format SEKATA.", "error");
        }
    };
    reader.readAsText(file);
}

/* ==========================================================================
   MODAL FOCUS MANAGEMENT, OFFLINE SYNC & INITIALIZATION
   ========================================================================== */

function getModalFocusable(modal) {
    return Array.from(modal.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter(el => el.offsetParent !== null);
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    lastFocusedBeforeModal = document.activeElement;
    modal.classList.remove('hidden');
    const focusables = getModalFocusable(modal);
    if (focusables.length > 0) {
        setTimeout(() => focusables[0].focus(), 20);
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('hidden');
    if (lastFocusedBeforeModal && typeof lastFocusedBeforeModal.focus === 'function') {
        lastFocusedBeforeModal.focus();
        lastFocusedBeforeModal = null;
    }
}

document.getElementById('openSidebar').addEventListener('click', () => document.getElementById('sidebar').classList.remove('-translate-x-full'));
document.getElementById('closeSidebar').addEventListener('click', () => document.getElementById('sidebar').classList.add('-translate-x-full'));

document.addEventListener('keydown', (e) => {
    const openModalEl = document.querySelector('.fixed.inset-0:not(.hidden)[role="dialog"]');
    if (!openModalEl) return;

    if (e.key === 'Escape') {
        closeModal(openModalEl.id);
        return;
    }

    if (e.key === 'Tab') {
        const focusables = getModalFocusable(openModalEl);
        if (focusables.length === 0) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }
});

function syncWorkspaceOfflineBanner() {
    const banner = document.getElementById('workspaceOfflineBanner');
    if (!banner) return;
    banner.classList.toggle('is-hidden', navigator.onLine);
}

window.addEventListener('online', () => {
    syncWorkspaceOfflineBanner();
    showToast("Koneksi internet kembali tersambung.", "success");
});
window.addEventListener('offline', () => {
    syncWorkspaceOfflineBanner();
    showToast("Jaringan terputus. Perubahan data tetap tersimpan lokal.", "warning");
});

function refreshAll() {
    renderPrograms();
    renderDashboard();
    renderRenjaTable();
    renderJadwal();
    renderNotulenLembarPleno();
    renderPleno();
    renderUsers();
}

const savedRole = localStorage.getItem('sekata_pro_role');
if (savedRole && ['Master', 'Admin', 'User'].includes(savedRole)) {
    document.getElementById('roleSelector').value = savedRole;
}
if (localStorage.getItem('sekata_dark_mode') === '1') {
    document.body.classList.add('dark-mode');
    document.getElementById('btnDarkMode').innerHTML = `<i data-lucide="sun" class="w-4 h-4 text-amber-400"></i>`;
}

syncWorkspaceOfflineBanner();
changeRole();
