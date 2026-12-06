<script setup lang="ts">
import { ref } from 'vue';
import { Copy, Printer, QrCode } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import { useReportVerifications } from '@/Composables/useReportVerifications';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import { extractErrorMessage } from '@/lib/errors';
import type { IssuedReportQr, ReportType } from '@/types/sekata';

const props = withDefaults(
    defineProps<{
        tahunAnggaran: number | null;
        reportType: ReportType;
        label?: string;
        filter?: Record<string, string>;
    }>(),
    { label: 'Cetak QR' },
);

const { issueVerification } = useReportVerifications();
const { showToast } = useWorkspaceToast();

const issuing = ref<boolean>(false);
const dialogOpen = ref<boolean>(false);
const issued = ref<IssuedReportQr | null>(null);
const issueError = ref<string | null>(null);

async function handleIssue(): Promise<void> {
    if (props.tahunAnggaran === null) {
        showToast('Tahun Anggaran aktif belum tersedia.', 'warning');
        return;
    }

    issuing.value = true;
    issueError.value = null;

    try {
        issued.value = await issueVerification({
            tahunAnggaran: props.tahunAnggaran,
            reportType: props.reportType,
            filter: props.filter,
        });
        dialogOpen.value = true;
    } catch (err) {
        issueError.value = extractErrorMessage(err, 'Penerbitan QR gagal diproses.');
    } finally {
        issuing.value = false;
    }
}

async function copyVerifyLink(): Promise<void> {
    if (!issued.value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(issued.value.verify_url);
        showToast('Tautan verifikasi berhasil disalin.', 'success');
    } catch {
        showToast(`Salin manual tautan verifikasi: ${issued.value.verify_url}`, 'warning', 8000);
    }
}

function printReport(): void {
    window.print();
}
</script>

<template>
    <span class="inline-flex flex-col items-start gap-1">
        <Button
            variant="outline"
            size="sm"
            :disabled="issuing || tahunAnggaran === null"
            :title="`Terbitkan QR verifikasi ${reportType} TA ${tahunAnggaran ?? '—'}`"
            @click="handleIssue"
        >
            <QrCode class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
            <span>{{ issuing ? 'Menerbitkan...' : label }}</span>
        </Button>
        <span v-if="issueError" class="text-[11px] text-rose-700 dark:text-rose-300 max-w-56">{{ issueError }}</span>
    </span>

    <Dialog
        v-model:open="dialogOpen"
        title="Kode QR Laporan Resmi"
        description="QR ini membuka halaman /verifikasi dengan status sah/dicabut langsung dari basis data. Cetak halaman ini bersama laporan Anda."
    >
        <div v-if="issued" class="space-y-3 text-xs print-area">
            <Alert variant="warning">
                <span>Token baru diterbitkan untuk TA {{ issued.tahun_anggaran }} ({{ issued.report_type }}). Simpan kode ini — token lama tetap berlaku sampai dicabut Master.</span>
            </Alert>

            <div class="flex flex-col items-center gap-2 py-2">
                <img
                    :src="issued.qr_png_data_uri"
                    :alt="`Kode QR verifikasi ${issued.verification_code}`"
                    class="w-44 h-44 rounded-lg border border-slate-200 dark:border-slate-700 bg-white p-1.5"
                >
                <p class="font-mono font-bold text-sm text-[#881337] dark:text-[#FDA4AF]">{{ issued.verification_code }}</p>
                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400 break-all text-center">{{ issued.verify_url }}</p>
            </div>

            <div class="pt-2 flex flex-wrap justify-end gap-2 border-t border-slate-100 dark:border-slate-800 no-print">
                <Button variant="outline" size="sm" @click="copyVerifyLink">
                    <Copy class="w-3.5 h-3.5" />
                    <span>Salin Tautan</span>
                </Button>
                <Button variant="default" size="sm" @click="printReport">
                    <Printer class="w-3.5 h-3.5" />
                    <span>Cetak Laporan Web</span>
                </Button>
            </div>
        </div>
    </Dialog>
</template>
