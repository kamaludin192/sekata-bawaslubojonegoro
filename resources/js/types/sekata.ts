export type UserRole = 'Master' | 'Admin' | 'User';

export type TahunAnggaranStatus = 'AKTIF' | 'ARSIP' | 'RENCANA';

export type WorkspaceTabId =
    | 'dashboard'
    | 'program'
    | 'renja'
    | 'jadwal'
    | 'notulen'
    | 'pleno'
    | 'users'
    | 'tautan';

export interface AuthUser {
    id: number;
    nama_lengkap: string;
    jabatan: string;
    email: string;
    role: UserRole;
    must_change_password: boolean;
    two_factor_confirmed: boolean;
}

export interface WorkspacePermissions {
    canManageData: boolean;
    canManageTahunAnggaran: boolean;
    canViewUsers: boolean;
    canManageMasterOrAdminUsers: boolean;
    canViewAuditLogs: boolean;
    canViewSensitiveAuditLogs: boolean;
}

export interface TahunAnggaranItem {
    id: number;
    tahun: number;
    label: string;
    status: TahunAnggaranStatus;
    created_at: string | null;
    updated_at: string | null;
}

export interface UserItem {
    id: number;
    nip: string | null;
    nama_lengkap: string;
    jabatan: string;
    email: string;
    role: UserRole;
    is_active: boolean;
    must_change_password: boolean;
    two_factor_confirmed: boolean;
    last_login: string | null;
    created_at: string | null;
}

export interface AuditLogItem {
    id: number;
    user_id: number | null;
    user_email_snapshot: string;
    user_role_snapshot: string;
    action: string;
    entity_type: string | null;
    entity_id: number | null;
    ip_address: string;
    user_agent: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    created_at: string | null;
}

export interface AuditLogPaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface DeviceSessionItem {
    id: string;
    ip_address: string | null;
    user_agent: string | null;
    last_activity: string;
    is_current: boolean;
}

export type ProgramStatus = 'PERENCANAAN' | 'BERJALAN' | 'TERCAPAI' | 'PERLU ATENSI';

export interface ProgramKerjaItem {
    id: number;
    tahun_anggaran: number;
    kode_program: string;
    nama_program: string;
    penanggung_jawab: string;
    target_output: string;
    capaian_persen: number;
    status_program: ProgramStatus;
    keterangan: string | null;
    renja_count: number;
    created_at: string | null;
    updated_at: string | null;
}

export type KelompokAnggaran = 'Operasional' | 'Non-Operasional';

export type TahapPencairan =
    | 'Belum Diajukan'
    | 'Pengajuan SPJ'
    | 'Verifikasi BPP'
    | 'Terbit SPM'
    | 'Cair SP2D';

export type RenjaStatus =
    | 'BERJALAN'
    | 'TERLAKSANA DAN TERSERAP'
    | 'TERLAKSANA BELUM TERSERAP'
    | 'BELUM TERLAKSANA'
    | 'POTENSI GESER';

export interface RenjaProgramSummary {
    id: number;
    kode_program: string;
    nama_program: string;
}

export interface RenjaKegiatanItem {
    id: number;
    tahun_anggaran: number;
    program_id: number | null;
    program?: RenjaProgramSummary | null;
    kode_kegiatan: string;
    nama_kegiatan: string;
    kelompok_anggaran: KelompokAnggaran;
    tipe_kegiatan: string;
    tanggal_kegiatan: string | null;
    pagu_semula: string;
    pagu: string;
    serapan: string;
    sisa_pagu: string;
    serapan_persen: string;
    tahap_pencairan: TahapPencairan;
    status_kegiatan: RenjaStatus;
    created_at: string | null;
    updated_at: string | null;
}

export interface JadwalPayload {
    scheduled: RenjaKegiatanItem[];
    unscheduled: RenjaKegiatanItem[];
}

export interface KurvaSPointItem {
    bulan: number;
    label: string;
    target_rpd: string;
    aktual_serapan: string | null;
    aktual_nominal: string | null;
}

export interface RpdTargetItem {
    bulan: number;
    target_kumulatif_persen: string;
    updated_by: number | null;
    updated_at: string | null;
}

export interface RevisiPaguLogItem {
    id: number;
    renja_id: number;
    nomor_revisi: string;
    pagu_sebelum: string;
    pagu_sesudah: string;
    selisih_pagu: string;
    keterangan: string;
    created_by: number | null;
    creator_name?: string | null;
    created_at: string | null;
}

export interface RealisasiLogItem {
    id: number;
    renja_id: number;
    tanggal_realisasi: string | null;
    serapan_sebelum: string;
    serapan_sesudah: string;
    selisih_realisasi: string;
    is_koreksi_turun: boolean;
    tahap_pencairan: TahapPencairan;
    catatan: string | null;
    created_by: number | null;
    creator_name?: string | null;
    created_at: string | null;
}

export interface ExecutiveSummaryKpi {
    total_pagu: string;
    total_serapan: string;
    sisa_pagu: string;
    serapan_persen: string;
    program_count: number;
    renja_count: number;
    potensi_geser_count: number;
    pleno_belum_selesai_count: number;
}

export interface ExecutiveSummaryPayload {
    tahun_anggaran: {
        tahun: number;
        label: string;
        status: TahunAnggaranStatus;
    };
    kpi: ExecutiveSummaryKpi;
    dimensi: {
        program_kerja: { count: number };
        renja: {
            count: number;
            status_counts: Record<string, number>;
        };
        pleno: {
            notulen_count: number;
            keputusan_count: number;
            belum_selesai_count: number;
        };
    };
    rpd_targets: Array<{
        bulan: number;
        target_kumulatif_persen: string;
    }>;
    kurva_s: KurvaSPointItem[];
}

export interface ImportRenjaResult {
    imported_count: number;
}

export type StatusLembar = 'DICATAT NOTULEN' | 'TERHIMPUN LEMBAR PLENO' | 'MASUK PLENO';

export type StatusPleno = 'BELUM SELESAI' | 'PROSES' | 'SELESAI';

export interface NotulenItem {
    id: number;
    tahun_anggaran: number;
    kode_butir: string;
    nomor_lembar: string;
    tanggal_catat: string | null;
    pengusul_nama: string;
    jabatan_pengusul: string;
    pokok_bahasan: string;
    catatan_notulen: string;
    status_lembar: StatusLembar;
    keputusan_count: number;
    created_at: string | null;
    updated_at: string | null;
}

export interface PelaksanaSummary {
    id: number;
    nama_lengkap: string;
    jabatan: string;
}

export interface KeputusanPlenoItem {
    id: number;
    kode_pleno: string;
    tahun_anggaran: number;
    notulen_id: number | null;
    asal_usulan: string | null;
    nomor_sidang: string;
    tanggal_rapat: string | null;
    isi_keputusan: string;
    pelaksana_id: number;
    pelaksana: PelaksanaSummary | null;
    tenggat_waktu: string | null;
    status_tindak_lanjut: StatusPleno;
    has_lampiran_bukti: boolean;
    lampiran_original_name: string | null;
    lampiran_mime: string | null;
    catatan_penyelesaian: string | null;
    is_mine: boolean;
    created_at: string | null;
    updated_at: string | null;
}

export interface PelaksanaLookupItem {
    id: number;
    nama_lengkap: string;
    jabatan: string;
    email: string;
    role: UserRole;
    is_active: boolean;
}

export type ReportType = 'renja_rekap' | 'anggaran_ringkasan' | 'lembar_pleno' | 'berita_acara_pleno';

export interface ReportVerificationItem {
    id: number;
    verification_code: string;
    tahun_anggaran: number;
    report_type: ReportType;
    summary_snapshot: Record<string, unknown>;
    payload_sha256: string;
    issued_at: string | null;
    revoked_at: string | null;
    revoke_reason: string | null;
    created_at: string | null;
}

export interface IssuedReportQr extends ReportVerificationItem {
    verify_url: string;
    qr_png_data_uri: string;
    payload_sha256_short: string;
}

export interface BackupMetadata {
    upload_max_filesize: string;
    post_max_size: string;
    upload_max_bytes: number;
    post_max_bytes: number;
    effective_max_bytes: number;
    effective_max_label: string;
    max_execution_time: number;
}

export interface BackupRestoreResult {
    users_synced_count: number;
    deactivated_users_count: number;
    tahun_anggarans_count: number;
    program_kerja_count: number;
    renja_kegiatan_count: number;
    rpd_targets_count: number;
    notulen_count: number;
    keputusan_pleno_count: number;
    revisi_pagu_logs_count: number;
    realisasi_logs_count: number;
}
