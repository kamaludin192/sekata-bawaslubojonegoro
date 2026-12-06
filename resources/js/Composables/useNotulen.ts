import { computed, ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import type { KeputusanPlenoItem, NotulenItem, StatusLembar } from '@/types/sekata';

export interface SaveNotulenPayload {
    tahun_anggaran?: number;
    kode_butir: string;
    nomor_lembar: string;
    tanggal_catat: string;
    pengusul_nama: string;
    jabatan_pengusul: string;
    pokok_bahasan: string;
    catatan_notulen: string;
    status_lembar?: StatusLembar | null;
}

export interface RatifyNotulenPayload {
    kode_pleno: string;
    nomor_sidang: string;
    tanggal_rapat: string;
    isi_keputusan: string;
    pelaksana_id: number;
    tenggat_waktu: string;
}

export interface RatifyNotulenResult {
    keputusan_pleno: KeputusanPlenoItem;
    notulen: NotulenItem;
}

export function useNotulen() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const items = ref<NotulenItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    const searchQuery = ref<string>('');
    const statusFilter = ref<'ALL' | StatusLembar>('ALL');
    const nomorLembarFilter = ref<string>('ALL');

    const nomorLembarOptions = computed<string[]>(() => {
        const values = new Set(items.value.map((item) => item.nomor_lembar));
        return [...values].sort((a, b) => a.localeCompare(b, 'id'));
    });

    const filteredItems = computed<NotulenItem[]>(() => {
        const q = searchQuery.value.trim().toLowerCase();
        return items.value.filter((item) => {
            const matchStatus = statusFilter.value === 'ALL' || item.status_lembar === statusFilter.value;
            const matchNomor =
                nomorLembarFilter.value === 'ALL' || item.nomor_lembar === nomorLembarFilter.value;
            const matchQuery =
                q === '' ||
                item.kode_butir.toLowerCase().includes(q) ||
                item.nomor_lembar.toLowerCase().includes(q) ||
                item.pokok_bahasan.toLowerCase().includes(q) ||
                item.pengusul_nama.toLowerCase().includes(q) ||
                item.catatan_notulen.toLowerCase().includes(q);
            return matchStatus && matchNomor && matchQuery;
        });
    });

    const summary = computed(() => ({
        total: items.value.length,
        dicatat: items.value.filter((item) => item.status_lembar === 'DICATAT NOTULEN').length,
        terhimpun: items.value.filter((item) => item.status_lembar === 'TERHIMPUN LEMBAR PLENO').length,
        masukPleno: items.value.filter((item) => item.status_lembar === 'MASUK PLENO').length,
    }));

    async function fetchNotulen(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;
        if (tahun === null) {
            items.value = [];
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<NotulenItem[]>(`/api/v1/notulen?${params.toString()}`);
            items.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar Notulen & Lembar Pleno.';
        } finally {
            loading.value = false;
        }
    }

    async function createNotulen(payload: SaveNotulenPayload): Promise<NotulenItem> {
        const tahun = payload.tahun_anggaran ?? activeTahun.value;
        const response = await api.post<NotulenItem>('/api/v1/notulen', {
            ...payload,
            tahun_anggaran: tahun,
        });
        await fetchNotulen(tahun);
        return response.data;
    }

    async function updateNotulen(notulenId: number, payload: SaveNotulenPayload): Promise<NotulenItem> {
        const response = await api.put<NotulenItem>(`/api/v1/notulen/${notulenId}`, payload);
        await fetchNotulen();
        return response.data;
    }

    async function archiveNotulen(notulenId: number): Promise<void> {
        await api.del<{ id: number }>(`/api/v1/notulen/${notulenId}`);
        await fetchNotulen();
    }

    async function ratifyNotulen(
        notulenId: number,
        payload: RatifyNotulenPayload,
    ): Promise<RatifyNotulenResult> {
        const response = await api.post<RatifyNotulenResult>(
            `/api/v1/notulen/${notulenId}/promote`,
            payload,
        );
        await fetchNotulen();
        return response.data;
    }

    watch(
        activeTahun,
        (tahun) => {
            if (tahun !== null) {
                void fetchNotulen(tahun);
            }
        },
        { immediate: true },
    );

    return {
        activeTahun,
        items,
        filteredItems,
        nomorLembarOptions,
        summary,
        loading,
        error,
        searchQuery,
        statusFilter,
        nomorLembarFilter,
        fetchNotulen,
        createNotulen,
        updateNotulen,
        archiveNotulen,
        ratifyNotulen,
    };
}
