import { ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import { renjaSyncTick } from '@/Composables/useRenja';
import { extractErrorMessage } from '@/lib/errors';
import type { ExecutiveSummaryPayload } from '@/types/sekata';

export function useExecutiveSummary() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const summary = ref<ExecutiveSummaryPayload | null>(null);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    async function fetchSummary(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;

        if (tahun === null) {
            summary.value = null;
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<ExecutiveSummaryPayload>(
                `/api/v1/executive-summary?${params.toString()}`,
            );
            summary.value = response.data ?? null;
        } catch (err) {
            error.value = extractErrorMessage(err, 'Gagal memuat ringkasan eksekutif.');
        } finally {
            loading.value = false;
        }
    }

    watch(
        [activeTahun, renjaSyncTick],
        () => {
            void fetchSummary();
        },
        { immediate: true },
    );

    return {
        activeTahun,
        summary,
        loading,
        error,
        fetchSummary,
    };
}
