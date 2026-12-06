<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Ban, Copy, QrCode } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Label from '@/Components/ui/Label.vue';
import Table from '@/Components/ui/Table.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { useReportVerifications } from '@/Composables/useReportVerifications';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { ReportVerificationItem } from '@/types/sekata';

const props = defineProps<{
    isMaster: boolean;
}>();

const { verifications, loading, error, fetchVerifications, revokeVerification, verifyUrl } = useReportVerifications();
const { showToast } = useWorkspaceToast();

const revokeDialogOpen = ref<boolean>(false);
const revokingItem = ref<ReportVerificationItem | null>(null);
const revokeReason = ref<string>('');
const revoking = ref<boolean>(false);
const revokeErrors = ref<ValidationErrors>({});
const revokeError = ref<string | null>(null);

const reportTypeLabels: Record<string, string> = {
    renja_rekap: 'Rekap RENJA',
    anggaran_ringkasan: 'Ringkasan Anggaran',
    lembar_pleno: 'Lembar Pleno',
    berita_acara_pleno: 'Berita Acara Pleno',
};

function formatDateTime(iso: string | null): string {
    return iso ? iso.replace('T', ' ').slice(0, 19) : '—';
}

async function copyLink(item: ReportVerificationItem): Promise<void> {
    const url = `${window.location.origin}${verifyUrl(item.verification_code)}`;

    try {
        await navigator.clipboard.writeText(url);
        showToast('Tautan verifikasi berhasil disalin.', 'success');
    } catch {
        showToast(`Salin manual tautan verifikasi: ${url}`, 'warning', 8000);
    }
}

function openRevokeDialog(item: ReportVerificationItem): void {
    revokingItem.value = item;
    revokeReason.value = '';
    revokeErrors.value = {};
    revokeError.value = null;
    revokeDialogOpen.value = true;
}

async function handleRevoke(): Promise<void> {
    if (!revokingItem.value) {
        return;
    }

    revoking.value = true;
    revokeErrors.value = {};
    revokeError.value = null;

    try {
        await revokeVerification(revokingItem.value.id, revokeReason.value.trim());
        revokeDialogOpen.value = false;
        showToast('Token verifikasi QR berhasil dicabut.', 'success');
        await fetchVerifications();
    } catch (err) {
        revokeErrors.value = extractValidationErrors(err);
        if (Object.keys(revokeErrors.value).length === 0) {
            revokeError.value = extractErrorMessage(err, 'Pencabutan token gagal diproses.');
        }
    } finally {
        revoking.value = false;
    }
}

onMounted(() => {
    void fetchVerifications();
});
</script>

<template>
    <Card class="p-5">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-700/40 flex items-center justify-center text-amber-700 dark:text-amber-300 shrink-0">
                <QrCode class="w-4 h-4" />
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Token Verifikasi QR</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Token <span class="font-mono">BWS-BJN-*</span> beserta status sah/dicabut langsung dari <span class="font-mono">report_verifications</span>. Pencabutan adalah kewenangan khusus Master.
                </p>
            </div>
        </div>

        <Alert v-if="error" variant="error" class="mt-3" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <div class="mt-4 overflow-x-auto">
            <Table>
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                        <th class="py-2.5 px-3">Kode</th>
                        <th class="py-2.5 px-3">Tipe</th>
                        <th class="py-2.5 px-3">TA</th>
                        <th class="py-2.5 px-3">Diterbitkan</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                    <tr v-if="loading && verifications.length === 0">
                        <td colspan="6" class="py-6 px-3 text-center text-xs text-slate-500 dark:text-slate-400">Memuat riwayat token QR...</td>
                    </tr>
                    <tr v-else-if="verifications.length === 0">
                        <td colspan="6" class="py-6 px-3 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada token verifikasi yang diterbitkan.</td>
                    </tr>
                    <tr
                        v-for="item in verifications"
                        :key="item.id"
                        class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors"
                    >
                        <td class="py-2.5 px-3 font-mono text-[11px] font-semibold text-[#881337] dark:text-[#FDA4AF] whitespace-nowrap">{{ item.verification_code }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-700 dark:text-slate-200 whitespace-nowrap">{{ reportTypeLabels[item.report_type] ?? item.report_type }}</td>
                        <td class="py-2.5 px-3 font-mono tabular-nums text-xs">{{ item.tahun_anggaran }}</td>
                        <td class="py-2.5 px-3 font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ formatDateTime(item.issued_at) }}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <Badge v-if="!item.revoked_at" variant="success">SAH</Badge>
                            <Badge v-else variant="danger">DICABUT</Badge>
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <Button variant="outline" size="sm" @click="copyLink(item)">
                                    <Copy class="w-3.5 h-3.5" />
                                    <span>Salin Tautan</span>
                                </Button>
                                <Button
                                    v-if="props.isMaster && !item.revoked_at"
                                    variant="destructive"
                                    size="sm"
                                    @click="openRevokeDialog(item)"
                                >
                                    <Ban class="w-3.5 h-3.5" />
                                    <span>Cabut Token</span>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </Table>
        </div>

        <AlertDialog
            v-model:open="revokeDialogOpen"
            title="Cabut Token Verifikasi QR?"
            description="Khusus Master. Halaman /verifikasi akan langsung menampilkan status DICABUT untuk kode ini. Alasan pencabutan wajib tercatat."
        >
            <div v-if="revokingItem" class="space-y-3 text-xs">
                <Alert v-if="revokeError" variant="error" role="alert">
                    <span>{{ revokeError }}</span>
                </Alert>

                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3 font-mono">
                    {{ revokingItem.verification_code }} • TA {{ revokingItem.tahun_anggaran }}
                </div>

                <div>
                    <Label for="revokeReasonInput">Alasan Pencabutan *</Label>
                    <Textarea
                        id="revokeReasonInput"
                        v-model="revokeReason"
                        :rows="3"
                        required
                        placeholder="Contoh: Terdapat revisi POK setelah cetak."
                        :invalid="Boolean(firstFieldError(revokeErrors, 'revoke_reason'))"
                    />
                    <p v-if="firstFieldError(revokeErrors, 'revoke_reason')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(revokeErrors, 'revoke_reason') }}
                    </p>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <Button variant="outline" size="sm" :disabled="revoking" @click="revokeDialogOpen = false">Batal</Button>
                    <Button variant="destructive" size="sm" :disabled="revoking || revokeReason.trim().length < 3" @click="handleRevoke">
                        {{ revoking ? 'Memproses...' : 'Ya, Cabut Token' }}
                    </Button>
                </div>
            </div>
        </AlertDialog>
    </Card>
</template>
