import { ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import type { UserItem, UserRole } from '@/types/sekata';

export interface CreateUserPayload {
    nip: string | null;
    nama_lengkap: string;
    jabatan: string;
    email: string;
    role: UserRole;
    is_active: boolean;
    actor_password?: string | null;
    actor_totp_code?: string | null;
}

export interface UpdateUserPayload {
    nip: string | null;
    nama_lengkap: string;
    jabatan: string;
    role: UserRole;
    is_active: boolean;
    actor_password?: string | null;
    actor_totp_code?: string | null;
}

export interface MasterReauthPayload {
    actor_password?: string | null;
    actor_totp_code?: string | null;
}

export interface OneTimePasswordResult {
    user: UserItem;
    temporary_password: string;
}

export function useUserManagement() {
    const api = useApiClient();
    const users = ref<UserItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    async function fetchUsers(): Promise<void> {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.get<UserItem[]>('/api/v1/users');
            users.value = response.data ?? [];
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Gagal memuat daftar akun pengguna.';
        } finally {
            loading.value = false;
        }
    }

    async function createUser(payload: CreateUserPayload): Promise<OneTimePasswordResult> {
        const response = await api.post<OneTimePasswordResult>('/api/v1/users', payload);
        await fetchUsers();
        return response.data;
    }

    async function updateUser(userId: number, payload: UpdateUserPayload): Promise<UserItem> {
        const response = await api.put<UserItem>(`/api/v1/users/${userId}`, payload);
        await fetchUsers();
        return response.data;
    }

    async function toggleUserActive(
        userId: number,
        isActive: boolean,
        reauth: MasterReauthPayload = {},
    ): Promise<UserItem> {
        const response = await api.post<UserItem>(`/api/v1/users/${userId}/toggle-active`, {
            is_active: isActive,
            ...reauth,
        });
        await fetchUsers();
        return response.data;
    }

    async function resetUserSecurity(
        userId: number,
        reauth: MasterReauthPayload = {},
    ): Promise<OneTimePasswordResult> {
        const response = await api.post<OneTimePasswordResult>(
            `/api/v1/users/${userId}/reset-security`,
            reauth,
        );
        await fetchUsers();
        return response.data;
    }

    return {
        users,
        loading,
        error,
        fetchUsers,
        createUser,
        updateUser,
        toggleUserActive,
        resetUserSecurity,
    };
}
