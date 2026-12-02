import { useApiClient } from '@/Composables/useApiClient';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import type { TahunAnggaranItem, TahunAnggaranStatus } from '@/types/sekata';

export interface CreateTahunAnggaranPayload {
    tahun: number;
    label: string;
    status: TahunAnggaranStatus;
}

export interface UpdateTahunAnggaranPayload {
    label: string;
    status: TahunAnggaranStatus;
}

export function useTahunAnggaran() {
    const api = useApiClient();
    const {
        tahunAnggaranList,
        loadingTahun,
        errorTahun,
        loadTahunAnggaran,
    } = useActiveTahunAnggaran();

    async function createTahunAnggaran(payload: CreateTahunAnggaranPayload): Promise<TahunAnggaranItem> {
        const response = await api.post<TahunAnggaranItem>('/api/v1/tahun-anggaran', payload);
        await loadTahunAnggaran(response.data.tahun);
        return response.data;
    }

    async function updateTahunAnggaran(
        tahun: number,
        payload: UpdateTahunAnggaranPayload,
    ): Promise<TahunAnggaranItem> {
        const response = await api.put<TahunAnggaranItem>(`/api/v1/tahun-anggaran/${tahun}`, payload);
        await loadTahunAnggaran();
        return response.data;
    }

    return {
        items: tahunAnggaranList,
        loading: loadingTahun,
        error: errorTahun,
        refresh: loadTahunAnggaran,
        createTahunAnggaran,
        updateTahunAnggaran,
    };
}
