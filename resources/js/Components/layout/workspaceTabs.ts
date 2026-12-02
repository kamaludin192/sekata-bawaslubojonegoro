import type { WorkspacePermissions, WorkspaceTabId } from '@/types/sekata';

export type SidebarGroupId = 'tata_kelola' | 'pleno' | 'administrasi';

export interface WorkspaceTabMeta {
    id: WorkspaceTabId;
    group: SidebarGroupId;
    navLabel: string;
    breadcrumbLabel: string;
    pageTitle: string;
    icon: string;
    requiresUsersAccess?: boolean;
}

export const SIDEBAR_GROUPS: Array<{ id: SidebarGroupId; label: string }> = [
    { id: 'tata_kelola', label: 'Ringkasan & Tata Kelola' },
    { id: 'pleno', label: 'Persidangan & Pleno' },
    { id: 'administrasi', label: 'Administrasi & Cadangan' },
];

export const WORKSPACE_TABS: WorkspaceTabMeta[] = [
    {
        id: 'dashboard',
        group: 'tata_kelola',
        navLabel: 'Ikhtisar Eksekutif',
        breadcrumbLabel: 'Ikhtisar Eksekutif',
        pageTitle: 'Kontrol Penuh Tata Kelola Kelembagaan',
        icon: 'bar-chart-3',
    },
    {
        id: 'program',
        group: 'tata_kelola',
        navLabel: 'Program Kerja',
        breadcrumbLabel: 'Program Kerja',
        pageTitle: 'Dimensi 1: Program Kerja Kelembagaan',
        icon: 'compass',
    },
    {
        id: 'renja',
        group: 'tata_kelola',
        navLabel: 'Data RENJA & POK',
        breadcrumbLabel: 'Data RENJA & POK',
        pageTitle: 'Dimensi 2 & 4: Data RENJA, Realisasi & POK',
        icon: 'table-2',
    },
    {
        id: 'jadwal',
        group: 'tata_kelola',
        navLabel: 'Jadwal Kegiatan',
        breadcrumbLabel: 'Jadwal Kegiatan',
        pageTitle: 'Agenda Pelaksanaan & Pos Belum Terjadwal',
        icon: 'calendar',
    },
    {
        id: 'notulen',
        group: 'pleno',
        navLabel: 'Notulen & Lembar Pleno',
        breadcrumbLabel: 'Notulen & Lembar Pleno',
        pageTitle: 'Dimensi 3: Notulen & Himpunan Lembar Pleno',
        icon: 'pen-line',
    },
    {
        id: 'pleno',
        group: 'pleno',
        navLabel: 'Keputusan Pleno',
        breadcrumbLabel: 'Keputusan Pleno',
        pageTitle: 'Dimensi 3: Register Keputusan & Instruksi Pleno',
        icon: 'file-signature',
    },
    {
        id: 'users',
        group: 'administrasi',
        navLabel: 'Manajemen Pengguna',
        breadcrumbLabel: 'Manajemen Pengguna',
        pageTitle: 'Kelola Akun, Tahun Anggaran & Audit Log',
        icon: 'users',
        requiresUsersAccess: true,
    },
    {
        id: 'tautan',
        group: 'administrasi',
        navLabel: 'Portal & Backup Data',
        breadcrumbLabel: 'Portal & Backup Data',
        pageTitle: 'Sesi Perangkat, Tautan & Cadangan Data',
        icon: 'grid',
    },
];

export function isTabVisibleForPermissions(
    tab: WorkspaceTabMeta,
    permissions: WorkspacePermissions,
): boolean {
    if (tab.requiresUsersAccess) {
        return permissions.canViewUsers;
    }
    return true;
}

export function findWorkspaceTab(tabId: WorkspaceTabId): WorkspaceTabMeta {
    return WORKSPACE_TABS.find((t) => t.id === tabId) ?? WORKSPACE_TABS[0];
}
