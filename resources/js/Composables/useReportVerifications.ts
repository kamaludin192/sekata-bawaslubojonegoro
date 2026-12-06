import { ref } from 'vue';
import { useApiClient } from '@/Composables/useApiClient';
import { extractErrorMessage } from '@/lib/errors';
import type {
    IssuedReportQr,
    ReportType,
    ReportVerificationItem,
} from '@/types/sekata';

export interface IssueVerificationPayload {
    tahunAnggaran: number;
    reportType: ReportType;
    filter?: Record<string, string>;
}

export function useReportVerifications() {
    const api = useApiClient();
    const verifications = ref<ReportVerificationItem[]>([]);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    async function fetchVerifications(): Promise<void> {
        loading.value = true;
        error.value = null;

        try {
            const response = await api.get<ReportVerificationItem[]>('/api/v1/reports/verifications');
            verifications.value = response.data ?? [];
        } catch (err) {
            error.value = extractErrorMessage(err, 'Gagal memuat riwayat verifikasi QR.');
        } finally {
            loading.value = false;
        }
    }

    async function issueVerification(payload: IssueVerificationPayload): Promise<IssuedReportQr> {
        const response = await api.post<IssuedReportQr>('/api/v1/reports/verifications', {
            tahun_anggaran: payload.tahunAnggaran,
            report_type: payload.reportType,
            filter: payload.filter ?? {},
        });

        return response.data;
    }

    async function revokeVerification(id: number, reason: string): Promise<ReportVerificationItem> {
        const response = await api.post<ReportVerificationItem>(
            `/api/v1/reports/verifications/${id}/revoke`,
            { revoke_reason: reason },
        );

        const updated = response.data;
        verifications.value = verifications.value.map((item) =>
            item.id === updated.id ? { ...item, ...updated } : item,
        );

        return updated;
    }

    function lembarDocUrl(tahun: number, nomorLembar?: string | null): string {
        const params = new URLSearchParams({ ta: String(tahun) });
        if (nomorLembar) {
            params.set('nomor_lembar', nomorLembar);
        }

        return `/api/v1/notulen/export-doc?${params.toString()}`;
    }

    function beritaAcaraDocUrl(tahun: number, nomorSidang?: string | null): string {
        const params = new URLSearchParams({ ta: String(tahun) });
        if (nomorSidang) {
            params.set('nomor_sidang', nomorSidang);
        }

        return `/api/v1/pleno/export-doc?${params.toString()}`;
    }

    function verifyUrl(code: string): string {
        return `/verifikasi?code=${encodeURIComponent(code)}`;
    }

    return {
        verifications,
        loading,
        error,
        fetchVerifications,
        issueVerification,
        revokeVerification,
        lembarDocUrl,
        beritaAcaraDocUrl,
        verifyUrl,
    };
}
