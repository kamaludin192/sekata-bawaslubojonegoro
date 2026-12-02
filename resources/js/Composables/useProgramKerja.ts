import { computed, ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import type { ProgramKerjaItem, ProgramStatus } from '@/types/sekata';

export interface SaveProgramKerjaPayload {
    tahun_anggaran?: number;
    kode_program: string;
    nama_program: string;
    penanggung_jawab: string;
    target_output: string;
    capaian_persen: number;
    status_program: ProgramStatus;
    keterangan: string | null;
}

export function useProgramKerja() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const programs = ref<ProgramKerjaItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    const searchQuery = ref<string>('');
    const statusFilter = ref<'ALL' | ProgramStatus>('ALL');

    const filteredPrograms = computed<ProgramKerjaItem[]>(() => {
        const q = searchQuery.value.trim().toLowerCase();
        return programs.value.filter((item) => {
            const matchStatus =
                statusFilter.value === 'ALL' || item.status_program === statusFilter.value;
            const matchQuery =
                q === '' ||
                item.kode_program.toLowerCase().includes(q) ||
                item.nama_program.toLowerCase().includes(q) ||
                item.penanggung_jawab.toLowerCase().includes(q);
            return matchStatus && matchQuery;
        });
    });

    const summary = computed(() => {
        const total = programs.value.length;
        const avgCapaian =
            total > 0
                ? Math.round(programs.value.reduce((acc, item) => acc + item.capaian_persen, 0) / total)
                : 0;
        const tercapaiCount = programs.value.filter(
            (item) => item.status_program === 'TERCAPAI',
        ).length;
        const perluAtensiCount = programs.value.filter(
            (item) => item.status_program === 'PERLU ATENSI',
        ).length;

        return {
            total,
            avgCapaian,
            tercapaiCount,
            perluAtensiCount,
        };
    });

    async function fetchPrograms(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;
        if (tahun === null) {
            programs.value = [];
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<ProgramKerjaItem[]>(
                `/api/v1/program-kerja?${params.toString()}`,
            );
            programs.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar Program Kerja.';
        } finally {
            loading.value = false;
        }
    }

    async function createProgram(payload: SaveProgramKerjaPayload): Promise<ProgramKerjaItem> {
        const tahun = payload.tahun_anggaran ?? activeTahun.value;
        const response = await api.post<ProgramKerjaItem>('/api/v1/program-kerja', {
            ...payload,
            tahun_anggaran: tahun,
        });
        await fetchPrograms(tahun);
        return response.data;
    }

    async function updateProgram(
        programId: number,
        payload: SaveProgramKerjaPayload,
    ): Promise<ProgramKerjaItem> {
        const response = await api.put<ProgramKerjaItem>(
            `/api/v1/program-kerja/${programId}`,
            payload,
        );
        await fetchPrograms();
        return response.data;
    }

    async function archiveProgram(programId: number): Promise<void> {
        await api.del<{ id: number }>(`/api/v1/program-kerja/${programId}`);
        await fetchPrograms();
    }

    watch(
        activeTahun,
        (tahun) => {
            if (tahun !== null) {
                fetchPrograms(tahun);
            }
        },
        { immediate: true },
    );

    return {
        activeTahun,
        programs,
        filteredPrograms,
        summary,
        loading,
        error,
        searchQuery,
        statusFilter,
        fetchPrograms,
        createProgram,
        updateProgram,
        archiveProgram,
    };
}
