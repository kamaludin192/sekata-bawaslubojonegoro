import { ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import type { AuditLogItem, AuditLogPaginationMeta } from '@/types/sekata';

export function useAuditLogs() {
    const api = useApiClient();
    const logs = ref<AuditLogItem[]>([]);
    const meta = ref<AuditLogPaginationMeta>({
        current_page: 1,
        last_page: 1,
        per_page: 25,
        total: 0,
    });
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    const actionFilter = ref<string>('');

    async function fetchLogs(page = 1): Promise<void> {
        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.set('page', String(page));
            if (actionFilter.value.trim().length > 0) {
                params.set('action', actionFilter.value.trim());
            }

            const response = await api.get<AuditLogItem[]>(`/api/v1/audit-logs?${params.toString()}`);
            logs.value = response.data ?? [];

            const rawMeta = response.meta ?? {};
            meta.value = {
                current_page: Number(rawMeta.current_page ?? page),
                last_page: Number(rawMeta.last_page ?? 1),
                per_page: Number(rawMeta.per_page ?? 25),
                total: Number(rawMeta.total ?? logs.value.length),
            };
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat catatan audit sistem.';
        } finally {
            loading.value = false;
        }
    }

    return {
        logs,
        meta,
        loading,
        error,
        actionFilter,
        fetchLogs,
    };
}
