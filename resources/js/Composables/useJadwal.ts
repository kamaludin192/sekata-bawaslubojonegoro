import { ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import { renjaSyncTick } from '@/Composables/useRenja';
import type { JadwalPayload, RenjaKegiatanItem } from '@/types/sekata';

export function useJadwal() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const scheduled = ref<RenjaKegiatanItem[]>([]);
    const unscheduled = ref<RenjaKegiatanItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    async function fetchJadwal(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;
        if (tahun === null) {
            scheduled.value = [];
            unscheduled.value = [];
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<JadwalPayload>(`/api/v1/jadwal?${params.toString()}`);
            scheduled.value = response.data?.scheduled ?? [];
            unscheduled.value = response.data?.unscheduled ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat jadwal kegiatan.';
        } finally {
            loading.value = false;
        }
    }

    watch(
        [activeTahun, renjaSyncTick],
        ([tahun]) => {
            if (tahun !== null) {
                fetchJadwal(tahun);
            }
        },
        { immediate: true },
    );

    return {
        activeTahun,
        scheduled,
        unscheduled,
        loading,
        error,
        fetchJadwal,
    };
}
