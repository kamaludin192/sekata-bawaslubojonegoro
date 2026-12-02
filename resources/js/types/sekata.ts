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
