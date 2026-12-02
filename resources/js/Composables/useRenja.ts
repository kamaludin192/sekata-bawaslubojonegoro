import { computed, ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import { sumDecimalStrings } from '@/lib/formatters';
import type {
    KelompokAnggaran,
    RenjaKegiatanItem,
    RenjaStatus,
    TahapPencairan,
} from '@/types/sekata';

export interface CreateRenjaPayload {
    tahun_anggaran?: number;
    program_id: number | null;
    kode_kegiatan: string;
    nama_kegiatan: string;
    kelompok_anggaran: KelompokAnggaran;
    tipe_kegiatan: string;
    tanggal_kegiatan: string | null;
    pagu: string;
    serapan: string;
    tahap_pencairan: TahapPencairan;
    status_kegiatan: RenjaStatus;
}

// Update payload strictly omits pagu, pagu_semula, and serapan so Edit RENJA never sends locked fields.
export interface UpdateRenjaPayload {
    program_id: number | null;
    kode_kegiatan: string;
    nama_kegiatan: string;
    kelompok_anggaran: KelompokAnggaran;
    tipe_kegiatan: string;
    tanggal_kegiatan: string | null;
    tahap_pencairan: TahapPencairan;
    status_kegiatan: RenjaStatus;
}

export const renjaSyncTick = ref<number>(0);

export function notifyRenjaMutated(): void {
    renjaSyncTick.value += 1;
}

export function useRenja() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const items = ref<RenjaKegiatanItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    const searchQuery = ref<string>('');
    const programFilter = ref<string>('ALL');
    const kelompokFilter = ref<'ALL' | KelompokAnggaran>('ALL');
    const statusFilter = ref<'ALL' | RenjaStatus>('ALL');

    const filteredItems = computed<RenjaKegiatanItem[]>(() => {
        const q = searchQuery.value.trim().toLowerCase();
        return items.value.filter((item) => {
            const matchProgram =
                programFilter.value === 'ALL' ||
                String(item.program_id ?? '') === programFilter.value;
            const matchKelompok =
                kelompokFilter.value === 'ALL' ||
                item.kelompok_anggaran === kelompokFilter.value;
            const matchStatus =
                statusFilter.value === 'ALL' || item.status_kegiatan === statusFilter.value;
            const matchQuery =
                q === '' ||
                item.kode_kegiatan.toLowerCase().includes(q) ||
                item.nama_kegiatan.toLowerCase().includes(q) ||
                item.tipe_kegiatan.toLowerCase().includes(q);
            return matchProgram && matchKelompok && matchStatus && matchQuery;
        });
    });

    const summary = computed(() => {
        const totalPagu = sumDecimalStrings(items.value.map((i) => i.pagu));
        const totalSerapan = sumDecimalStrings(items.value.map((i) => i.serapan));
        const totalSisa = sumDecimalStrings(items.value.map((i) => i.sisa_pagu));
        const potensiGeserCount = items.value.filter(
            (i) => i.status_kegiatan === 'POTENSI GESER',
        ).length;

        return {
            count: items.value.length,
            totalPagu,
            totalSerapan,
            totalSisa,
            potensiGeserCount,
        };
    });

    async function fetchRenja(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;
        if (tahun === null) {
            items.value = [];
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<RenjaKegiatanItem[]>(
                `/api/v1/renja?${params.toString()}`,
            );
            items.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar RENJA.';
        } finally {
            loading.value = false;
        }
    }

    async function createRenja(payload: CreateRenjaPayload): Promise<RenjaKegiatanItem> {
        const tahun = payload.tahun_anggaran ?? activeTahun.value;
        const response = await api.post<RenjaKegiatanItem>('/api/v1/renja', {
            ...payload,
            tahun_anggaran: tahun,
        });
        notifyRenjaMutated();
        await fetchRenja(tahun);
        return response.data;
    }

    async function updateRenja(
        renjaId: number,
        payload: UpdateRenjaPayload,
    ): Promise<RenjaKegiatanItem> {
        const response = await api.put<RenjaKegiatanItem>(
            `/api/v1/renja/${renjaId}`,
            payload,
        );
        notifyRenjaMutated();
        await fetchRenja();
        return response.data;
    }

    async function archiveRenja(renjaId: number): Promise<void> {
        await api.del<{ id: number }>(`/api/v1/renja/${renjaId}`);
        notifyRenjaMutated();
        await fetchRenja();
    }

    watch(
        activeTahun,
        (tahun) => {
            if (tahun !== null) {
                fetchRenja(tahun);
            }
        },
        { immediate: true },
    );

    return {
        activeTahun,
        items,
        filteredItems,
        summary,
        loading,
        error,
        searchQuery,
        programFilter,
        kelompokFilter,
        statusFilter,
        fetchRenja,
        createRenja,
        updateRenja,
        archiveRenja,
    };
}
