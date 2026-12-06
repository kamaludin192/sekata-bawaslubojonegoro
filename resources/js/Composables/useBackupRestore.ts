import { ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import type { BackupMetadata, BackupRestoreResult } from '@/types/sekata';

export const BACKUP_DOWNLOAD_URL = '/api/v1/system/backup';

export function useBackupRestore() {
    const api = useApiClient();
    const metadata = ref<BackupMetadata | null>(null);
    const loadingMetadata = ref<boolean>(false);
    const metadataError = ref<string | null>(null);

    async function fetchMetadata(): Promise<void> {
        loadingMetadata.value = true;
        metadataError.value = null;

        try {
            const response = await api.get<BackupMetadata>('/api/v1/system/backup/metadata');
            metadata.value = response.data ?? null;
        } catch {
            metadata.value = null;
            metadataError.value = 'Metadata batas unggah server tidak dapat dimuat.';
        } finally {
            loadingMetadata.value = false;
        }
    }

    async function restoreBackup(
        file: File,
        currentPassword: string,
        totpCode: string,
    ): Promise<BackupRestoreResult> {
        const formData = new FormData();
        formData.append('backup_zip', file);
        formData.append('current_password', currentPassword);
        formData.append('totp_code', totpCode);

        const response = await api.postForm<BackupRestoreResult>('/api/v1/system/restore', formData);

        return response.data;
    }

    function downloadBackup(): void {
        if (typeof window === 'undefined') {
            return;
        }

        const link = document.createElement('a');
        link.href = BACKUP_DOWNLOAD_URL;
        link.rel = 'noopener';
        document.body.appendChild(link);
        link.click();
        link.remove();
    }

    return {
        metadata,
        loadingMetadata,
        metadataError,
        fetchMetadata,
        restoreBackup,
        downloadBackup,
    };
}
