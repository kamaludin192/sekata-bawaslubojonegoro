import type { RenjaStatus, TahapPencairan } from '@/types/sekata';

export type SemanticBadgeVariant =
    | 'default'
    | 'maroon'
    | 'rose'
    | 'danger'
    | 'warning'
    | 'success'
    | 'info'
    | 'indigo'
    | 'slateDark';

export function renjaStatusBadgeVariant(status: RenjaStatus): SemanticBadgeVariant {
    switch (status) {
        case 'TERLAKSANA DAN TERSERAP':
            return 'success';
        case 'BERJALAN':
            return 'info';
        case 'TERLAKSANA BELUM TERSERAP':
            return 'warning';
        case 'POTENSI GESER':
            return 'danger';
        case 'BELUM TERLAKSANA':
        default:
            return 'default';
    }
}

export function tahapPencairanBadgeVariant(tahap: TahapPencairan): SemanticBadgeVariant {
    switch (tahap) {
        case 'Cair SP2D':
            return 'success';
        case 'Terbit SPM':
            return 'indigo';
        case 'Verifikasi BPP':
            return 'info';
        case 'Pengajuan SPJ':
            return 'warning';
        case 'Belum Diajukan':
        default:
            return 'default';
    }
}
