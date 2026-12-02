import { ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import type { DeviceSessionItem } from '@/types/sekata';

export function useDeviceSessions() {
    const api = useApiClient();
    const sessions = ref<DeviceSessionItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    async function fetchSessions(): Promise<void> {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.get<DeviceSessionItem[]>('/api/v1/sessions');
            sessions.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar sesi perangkat.';
        } finally {
            loading.value = false;
        }
    }

    async function logoutOtherDevices(currentPassword: string): Promise<number> {
        const response = await api.post<{ revoked_sessions: number }>('/api/v1/sessions/logout-others', {
            current_password: currentPassword,
        });
        await fetchSessions();
        return response.data.revoked_sessions;
    }

    return {
        sessions,
        loading,
        error,
        fetchSessions,
        logoutOtherDevices,
    };
}
