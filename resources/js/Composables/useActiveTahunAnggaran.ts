import { computed, ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import type { TahunAnggaranItem } from '@/types/sekata';

const tahunAnggaranList = ref<TahunAnggaranItem[]>([]);
const activeTahun = ref<number | null>(null);
const loadingTahun = ref<boolean>(false);
const errorTahun = ref<string | null>(null);

function syncUrlTahunParam(tahun: number): void {
    if (typeof window === 'undefined') {
        return;
    }
    const url = new URL(window.location.href);
    url.searchParams.set('ta', String(tahun));
    window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
}

export function useActiveTahunAnggaran() {
    const api = useApiClient();

    const activeTahunRecord = computed<TahunAnggaranItem | null>(() => {
        if (activeTahun.value === null) {
            return null;
        }
        return tahunAnggaranList.value.find((item) => item.tahun === activeTahun.value) ?? null;
    });

    function resolvePreferredTahun(items: TahunAnggaranItem[], preferred?: number | null): number | null {
        if (items.length === 0) {
            return null;
        }

        if (preferred !== undefined && preferred !== null) {
            const match = items.find((item) => item.tahun === preferred);
            if (match) {
                return match.tahun;
            }
        }

        if (activeTahun.value !== null) {
            const currentMatch = items.find((item) => item.tahun === activeTahun.value);
            if (currentMatch) {
                return currentMatch.tahun;
            }
        }

        const activeStatusMatch = items.find((item) => item.status === 'AKTIF');
        return activeStatusMatch?.tahun ?? items[0].tahun;
    }

    async function loadTahunAnggaran(preferredTahun?: number | null): Promise<void> {
        loadingTahun.value = true;
        errorTahun.value = null;

        try {
            const response = await api.get<TahunAnggaranItem[]>('/api/v1/tahun-anggaran');
            tahunAnggaranList.value = response.data ?? [];

            const urlPreferred =
                typeof window !== 'undefined'
                    ? Number.parseInt(new URLSearchParams(window.location.search).get('ta') ?? '', 10)
                    : Number.NaN;

            const chosen = resolvePreferredTahun(
                tahunAnggaranList.value,
                preferredTahun ?? (Number.isFinite(urlPreferred) ? urlPreferred : null),
            );

            if (chosen !== null) {
                activeTahun.value = chosen;
            }
        } catch (err) {
            errorTahun.value = err instanceof Error ? err.message : 'Gagal memuat daftar Tahun Anggaran.';
        } finally {
            loadingTahun.value = false;
        }
    }

    function setActiveTahun(tahun: number): void {
        if (!tahunAnggaranList.value.some((item) => item.tahun === tahun)) {
            return;
        }
        activeTahun.value = tahun;
        syncUrlTahunParam(tahun);
    }

    return {
        tahunAnggaranList,
        activeTahun,
        activeTahunRecord,
        loadingTahun,
        errorTahun,
        loadTahunAnggaran,
        setActiveTahun,
    };
}
