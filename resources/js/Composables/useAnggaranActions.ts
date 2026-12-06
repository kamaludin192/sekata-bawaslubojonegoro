import { useApiClient } from '@/Composables/useApiClient';
import { notifyRenjaMutated } from '@/Composables/useRenja';
import type {
    ImportRenjaResult,
    KurvaSPointItem,
    RealisasiLogItem,
    RenjaKegiatanItem,
    RevisiPaguLogItem,
    RpdTargetItem,
} from '@/types/sekata';

export interface RevisiPokPayload {
    nomor_revisi: string;
    pagu_sesudah: string;
    keterangan: string;
}

export interface RpdTargetValuePayload {
    bulan: number;
    target_kumulatif_persen: string;
}

export interface RecordRealisasiPayload {
    serapan_sesudah: string;
    tanggal_realisasi: string;
    tahap_pencairan: string;
    catatan?: string | null;
}

export interface RevisiPokResult {
    renja: RenjaKegiatanItem;
    revisi_pagu_logs: RevisiPaguLogItem[];
}

export interface RecordRealisasiResult {
    renja: RenjaKegiatanItem;
    realisasi_log: RealisasiLogItem | null;
    kurva_s: KurvaSPointItem[];
}

export function useAnggaranActions() {
    const api = useApiClient();

    async function revisiPok(renjaId: number, payload: RevisiPokPayload): Promise<RevisiPokResult> {
        const response = await api.post<RevisiPokResult>(
            `/api/v1/renja/${renjaId}/revisi-pagu`,
            payload,
        );
        notifyRenjaMutated();

        return response.data;
    }

    async function updateRpdTargets(
        tahun: number,
        targets: RpdTargetValuePayload[],
    ): Promise<RpdTargetItem[]> {
        const response = await api.put<RpdTargetItem[]>(`/api/v1/rpd-targets/${tahun}`, {
            targets,
        });
        notifyRenjaMutated();

        return response.data;
    }

    async function recordRealisasi(
        renjaId: number,
        payload: RecordRealisasiPayload,
    ): Promise<RecordRealisasiResult> {
        const response = await api.post<RecordRealisasiResult>(
            `/api/v1/renja/${renjaId}/realisasi`,
            payload,
        );
        notifyRenjaMutated();

        return response.data;
    }

    async function importRenja(tahun: number, file: File): Promise<ImportRenjaResult> {
        const formData = new FormData();
        formData.append('tahun_anggaran', String(tahun));
        formData.append('file', file);

        const response = await api.postForm<ImportRenjaResult>('/api/v1/renja/import', formData);
        notifyRenjaMutated();

        return response.data;
    }

    async function exportRenja(tahun: number): Promise<void> {
        const response = await fetch(`/api/v1/renja/export?ta=${encodeURIComponent(String(tahun))}`, {
            method: 'GET',
            headers: {
                Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Ekspor RENJA gagal. Muat ulang halaman lalu coba kembali.');
        }

        const disposition = response.headers.get('Content-Disposition') ?? '';
        const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition);
        const filename = match?.[1] ? decodeURIComponent(match[1]) : `Rekap-RENJA-${tahun}.xlsx`;

        const blob = await response.blob();
        const url = URL.createObjectURL(blob);

        try {
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = filename;
            anchor.rel = 'noopener';
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    return {
        revisiPok,
        updateRpdTargets,
        recordRealisasi,
        importRenja,
        exportRenja,
    };
}
