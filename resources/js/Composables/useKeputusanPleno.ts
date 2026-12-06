import { computed, ref, watch } from 'vue';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import type {
    KeputusanPlenoItem,
    PelaksanaLookupItem,
    StatusPleno,
    UserItem,
} from '@/types/sekata';

export interface SaveKeputusanPlenoPayload {
    tahun_anggaran?: number;
    kode_pleno: string;
    asal_usulan?: string | null;
    nomor_sidang: string;
    tanggal_rapat: string;
    isi_keputusan: string;
    pelaksana_id: number;
    tenggat_waktu: string;
}

export interface ReportProgressPayload {
    status_tindak_lanjut: StatusPleno;
    catatan_penyelesaian?: string | null;
}

export function useKeputusanPleno() {
    const api = useApiClient();
    const { activeTahun } = useActiveTahunAnggaran();

    const items = ref<KeputusanPlenoItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    const searchQuery = ref<string>('');
    const statusFilter = ref<'ALL' | StatusPleno>('ALL');
    const nomorSidangFilter = ref<string>('ALL');

    const nomorSidangOptions = computed<string[]>(() => {
        const values = new Set(items.value.map((item) => item.nomor_sidang));
        return [...values].sort((a, b) => a.localeCompare(b, 'id'));
    });

    const filteredItems = computed<KeputusanPlenoItem[]>(() => {
        const q = searchQuery.value.trim().toLowerCase();
        return items.value.filter((item) => {
            const matchStatus =
                statusFilter.value === 'ALL' || item.status_tindak_lanjut === statusFilter.value;
            const matchNomor =
                nomorSidangFilter.value === 'ALL' || item.nomor_sidang === nomorSidangFilter.value;
            const matchQuery =
                q === '' ||
                item.kode_pleno.toLowerCase().includes(q) ||
                item.nomor_sidang.toLowerCase().includes(q) ||
                item.isi_keputusan.toLowerCase().includes(q) ||
                (item.pelaksana?.nama_lengkap.toLowerCase().includes(q) ?? false);
            return matchStatus && matchNomor && matchQuery;
        });
    });

    const summary = computed(() => ({
        total: items.value.length,
        belumSelesai: items.value.filter((item) => item.status_tindak_lanjut === 'BELUM SELESAI').length,
        proses: items.value.filter((item) => item.status_tindak_lanjut === 'PROSES').length,
        selesai: items.value.filter((item) => item.status_tindak_lanjut === 'SELESAI').length,
        milikSaya: items.value.filter((item) => item.is_mine && item.status_tindak_lanjut !== 'SELESAI').length,
    }));

    async function fetchKeputusan(tahunOverride?: number | null): Promise<void> {
        const tahun = tahunOverride ?? activeTahun.value;
        if (tahun === null) {
            items.value = [];
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams({ ta: String(tahun) });
            const response = await api.get<KeputusanPlenoItem[]>(`/api/v1/pleno?${params.toString()}`);
            items.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar Keputusan Pleno.';
        } finally {
            loading.value = false;
        }
    }

    async function createKeputusan(payload: SaveKeputusanPlenoPayload): Promise<KeputusanPlenoItem> {
        const tahun = payload.tahun_anggaran ?? activeTahun.value;
        const response = await api.post<KeputusanPlenoItem>('/api/v1/pleno', {
            ...payload,
            tahun_anggaran: tahun,
        });
        await fetchKeputusan(tahun);
        return response.data;
    }

    async function updateKeputusan(
        keputusanId: number,
        payload: SaveKeputusanPlenoPayload,
    ): Promise<KeputusanPlenoItem> {
        const response = await api.put<KeputusanPlenoItem>(`/api/v1/pleno/${keputusanId}`, payload);
        await fetchKeputusan();
        return response.data;
    }

    async function archiveKeputusan(keputusanId: number): Promise<void> {
        await api.del<{ id: number }>(`/api/v1/pleno/${keputusanId}`);
        await fetchKeputusan();
    }

    async function reopenKeputusan(keputusanId: number, alasan: string): Promise<KeputusanPlenoItem> {
        const response = await api.post<KeputusanPlenoItem>(`/api/v1/pleno/${keputusanId}/reopen`, {
            alasan,
        });
        await fetchKeputusan();
        return response.data;
    }

    async function reportProgress(
        keputusanId: number,
        payload: ReportProgressPayload,
    ): Promise<KeputusanPlenoItem> {
        const response = await api.post<KeputusanPlenoItem>(
            `/api/v1/pleno/${keputusanId}/tindak-lanjut`,
            payload,
        );
        await fetchKeputusan();
        return response.data;
    }

    async function uploadBukti(keputusanId: number, file: File): Promise<KeputusanPlenoItem> {
        const formData = new FormData();
        formData.append('file', file);

        const response = await api.postForm<KeputusanPlenoItem>(
            `/api/v1/pleno/${keputusanId}/bukti`,
            formData,
        );
        await fetchKeputusan();
        return response.data;
    }

    function buktiUrl(keputusanId: number, download = false): string {
        return `/api/v1/pleno/${keputusanId}/bukti${download ? '?download=1' : ''}`;
    }

    async function fetchPelaksanaLookup(): Promise<PelaksanaLookupItem[]> {
        const response = await api.get<UserItem[]>('/api/v1/users');
        return (response.data ?? [])
            .filter((user) => user.is_active)
            .map((user) => ({
                id: user.id,
                nama_lengkap: user.nama_lengkap,
                jabatan: user.jabatan,
                email: user.email,
                role: user.role,
                is_active: user.is_active,
            }));
    }

    watch(
        activeTahun,
        (tahun) => {
            if (tahun !== null) {
                void fetchKeputusan(tahun);
            }
        },
        { immediate: true },
    );

    return {
        activeTahun,
        items,
        filteredItems,
        nomorSidangOptions,
        summary,
        loading,
        error,
        searchQuery,
        statusFilter,
        nomorSidangFilter,
        fetchKeputusan,
        createKeputusan,
        updateKeputusan,
        archiveKeputusan,
        reopenKeputusan,
        reportProgress,
        uploadBukti,
        buktiUrl,
        fetchPelaksanaLookup,
    };
}
