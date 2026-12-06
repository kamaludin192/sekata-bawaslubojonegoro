<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Chart } from 'chart.js';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardList,
    FolderKanban,
    Landmark,
    Percent,
    Settings2,
    TrendingDown,
    Wallet,
} from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import { useAnggaranActions, type RpdTargetValuePayload } from '@/Composables/useAnggaranActions';
import { useDarkMode } from '@/Composables/useDarkMode';
import { useExecutiveSummary } from '@/Composables/useExecutiveSummary';
import { useKurvaS } from '@/Composables/useKurvaS';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import IssueQrButton from '@/Features/Verification/IssueQrButton.vue';
import RpdTargetModal from '@/Features/Anggaran/RpdTargetModal.vue';
import { formatRupiah } from '@/lib/formatters';
import type { RenjaStatus, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const { activeTahun, summary, loading, error } = useExecutiveSummary();
const { updateRpdTargets } = useAnggaranActions();
const { isDark } = useDarkMode();
const { showToast } = useWorkspaceToast();

const rpdModalOpen = ref<boolean>(false);
const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart<'line'> | null = null;

const { chartData, chartOptions } = useKurvaS(
    computed(() => summary.value?.kurva_s ?? []),
    isDark,
);

const statusRows = computed(() => {
    const counts = summary.value?.dimensi.renja.status_counts ?? {};
    const total = summary.value?.dimensi.renja.count ?? 0;

    const rows: Array<{ status: RenjaStatus; count: number; variant: 'info' | 'success' | 'indigo' | 'warning' | 'danger' }> = [
        { status: 'BERJALAN', count: counts['BERJALAN'] ?? 0, variant: 'info' },
        { status: 'TERLAKSANA DAN TERSERAP', count: counts['TERLAKSANA DAN TERSERAP'] ?? 0, variant: 'success' },
        { status: 'TERLAKSANA BELUM TERSERAP', count: counts['TERLAKSANA BELUM TERSERAP'] ?? 0, variant: 'indigo' },
        { status: 'BELUM TERLAKSANA', count: counts['BELUM TERLAKSANA'] ?? 0, variant: 'warning' },
        { status: 'POTENSI GESER', count: counts['POTENSI GESER'] ?? 0, variant: 'danger' },
    ];

    return rows.map((row) => ({
        ...row,
        percent: total > 0 ? Math.round((row.count / total) * 100) : 0,
    }));
});

const hasUrgent = computed<boolean>(() => {
    if (!summary.value) {
        return false;
    }

    return summary.value.kpi.potensi_geser_count > 0 || summary.value.kpi.pleno_belum_selesai_count > 0;
});

function syncChart(): void {
    if (!chartCanvas.value || !summary.value) {
        return;
    }

    if (chart === null) {
        chart = new Chart(chartCanvas.value, {
            type: 'line',
            data: chartData.value,
            options: chartOptions.value,
        });

        return;
    }

    chart.data = chartData.value;
    chart.options = chartOptions.value;
    chart.update();
}

async function handleRpdSubmit(tahun: number, targets: RpdTargetValuePayload[]): Promise<void> {
    await updateRpdTargets(tahun, targets);
    showToast(`Target RPD Tahun Anggaran ${tahun} berhasil diperbarui.`, 'success');
}

watch(
    [() => summary.value, isDark],
    () => syncChart(),
);

onMounted(() => {
    syncChart();
});

onBeforeUnmount(() => {
    chart?.destroy();
    chart = null;
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-[#881337] dark:text-[#FDA4AF]">
                    Ikhtisar Eksekutif
                </p>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                    Tertib Anggaran &amp; Kurva-S
                    <span class="font-mono tabular-nums">TA {{ activeTahun ?? '—' }}</span>
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ summary?.tahun_anggaran.label ?? 'Memuat tahun anggaran...' }}
                    <span v-if="summary">• status {{ summary.tahun_anggaran.status }}</span>
                </p>
            </div>

            <div v-if="props.permissions.canManageData" class="flex flex-wrap items-center gap-2 no-print">
                <IssueQrButton
                    :tahun-anggaran="activeTahun"
                    report-type="anggaran_ringkasan"
                    label="Cetak QR & Unduh"
                />
                <Button variant="default" size="sm" @click="rpdModalOpen = true">
                    <Settings2 class="w-3.5 h-3.5" />
                    <span>Atur Target RPD</span>
                </Button>
            </div>
        </div>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Alert v-if="hasUrgent && summary" variant="warning" role="alert">
            <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
            <span>
                <strong>{{ summary.kpi.potensi_geser_count }} pos</strong> berstatus POTENSI GESER
                dan <strong>{{ summary.kpi.pleno_belum_selesai_count }} keputusan pleno</strong> belum selesai.
                Tinjau RENJA untuk menentukan langkah tindak lanjut.
            </span>
        </Alert>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <Card class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pagu RENJA</p>
                        <p class="mt-1 font-mono tabular-nums font-bold text-lg text-slate-900 dark:text-white">
                            {{ formatRupiah(summary?.kpi.total_pagu ?? '0.00') }}
                        </p>
                    </div>
                    <span class="rounded-lg bg-slate-100 dark:bg-slate-800 p-2 text-slate-600 dark:text-slate-300">
                        <Landmark class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <span class="font-mono tabular-nums">{{ summary?.kpi.renja_count ?? 0 }}</span> pos RENJA •
                    <span class="font-mono tabular-nums">{{ summary?.kpi.program_count ?? 0 }}</span> program
                </p>
            </Card>

            <Card class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Realisasi Terserap (SP2D)</p>
                        <p class="mt-1 font-mono tabular-nums font-bold text-lg text-emerald-700 dark:text-emerald-300">
                            {{ formatRupiah(summary?.kpi.total_serapan ?? '0.00') }}
                        </p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 dark:bg-emerald-950/40 p-2 text-emerald-700 dark:text-emerald-300">
                        <Wallet class="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2 flex items-center gap-2">
                    <div class="h-1.5 flex-1 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-emerald-600"
                            :style="{ width: `${Math.min(100, Number(summary?.kpi.serapan_persen ?? 0))}%` }"
                        ></div>
                    </div>
                    <span class="font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-300">
                        {{ summary?.kpi.serapan_persen ?? '0.00' }}%
                    </span>
                </div>
            </Card>

            <Card class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Sisa Pagu</p>
                        <p class="mt-1 font-mono tabular-nums font-bold text-lg text-slate-900 dark:text-white">
                            {{ formatRupiah(summary?.kpi.sisa_pagu ?? '0.00') }}
                        </p>
                    </div>
                    <span class="rounded-lg bg-amber-50 dark:bg-amber-950/40 p-2 text-amber-700 dark:text-amber-300">
                        <TrendingDown class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1">
                    <Percent class="w-3 h-3" />
                    Dihitung presisi bcmath skala 2
                </p>
            </Card>

            <Card class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Potensi Geser</p>
                        <p class="mt-1 font-mono tabular-nums font-bold text-lg text-rose-700 dark:text-rose-300">
                            {{ summary?.kpi.potensi_geser_count ?? 0 }} Pos
                        </p>
                    </div>
                    <span class="rounded-lg bg-rose-50 dark:bg-rose-950/40 p-2 text-rose-700 dark:text-rose-300">
                        <AlertTriangle class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                    {{ summary?.kpi.pleno_belum_selesai_count ?? 0 }} keputusan pleno belum selesai
                </p>
            </Card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
            <Card class="xl:col-span-2 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            Kurva-S Realisasi Anggaran
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Target RPD kumulatif (putus-putus) dibanding realisasi aktual SP2D.
                        </p>
                    </div>
                    <Badge variant="warning">Kumulatif (%)</Badge>
                </div>

                <div
                    class="mt-3 h-72 sm:h-80 relative"
                    role="img"
                    aria-label="Grafik Kurva-S target RPD dan realisasi aktual per bulan"
                >
                    <div v-if="loading && !summary" class="absolute inset-0 grid place-items-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat grafik Kurva-S...
                    </div>
                    <canvas v-show="summary" ref="chartCanvas"></canvas>
                </div>

                <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px]">
                    <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 px-2.5 py-2">
                        <p class="text-slate-500 dark:text-slate-400">Target akhir tahun</p>
                        <p class="font-mono tabular-nums font-semibold text-amber-700 dark:text-amber-300">
                            {{ summary?.kurva_s.at(-1)?.target_rpd ?? '0.00' }}%
                        </p>
                    </div>
                    <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 px-2.5 py-2">
                        <p class="text-slate-500 dark:text-slate-400">Realisasi bulan berjalan</p>
                        <p class="font-mono tabular-nums font-semibold text-[#881337] dark:text-[#FDA4AF]">
                            {{ summary?.kpi.serapan_persen ?? '0.00' }}%
                        </p>
                    </div>
                    <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 px-2.5 py-2">
                        <p class="text-slate-500 dark:text-slate-400">Sumber data</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-100">
                            Realisasi log server
                        </p>
                    </div>
                </div>
            </Card>

            <Card class="p-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Distribusi Status RENJA</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Klasifikasi pelaksanaan kegiatan.
                        </p>
                    </div>
                    <ClipboardList class="w-4 h-4 text-slate-400 dark:text-slate-500" />
                </div>

                <div class="mt-3 space-y-3">
                    <div v-for="row in statusRows" :key="row.status">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <Badge :variant="row.variant">{{ row.status }}</Badge>
                            </div>
                            <span class="font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-300 shrink-0">
                                {{ row.count }} ({{ row.percent }}%)
                            </span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div
                                :class="[
                                    'h-full rounded-full',
                                    row.variant === 'success' && 'bg-emerald-600',
                                    row.variant === 'info' && 'bg-sky-600',
                                    row.variant === 'indigo' && 'bg-indigo-600',
                                    row.variant === 'warning' && 'bg-amber-500',
                                    row.variant === 'danger' && 'bg-rose-600',
                                ]"
                                :style="{ width: `${row.percent}%` }"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 border-t border-slate-100 dark:border-slate-800 pt-3">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1">
                            <FolderKanban class="w-3.5 h-3.5" />
                            Program Kerja
                        </span>
                        <span class="font-mono tabular-nums font-semibold text-slate-900 dark:text-white">
                            {{ summary?.dimensi.program_kerja.count ?? 0 }}
                        </span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500 dark:text-slate-400 flex items-center gap-1">
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            RENJA Terdaftar
                        </span>
                        <span class="font-mono tabular-nums font-semibold text-slate-900 dark:text-white">
                            {{ summary?.dimensi.renja.count ?? 0 }}
                        </span>
                    </div>
                </div>
            </Card>
        </div>

        <RpdTargetModal
            v-model:open="rpdModalOpen"
            :tahun="activeTahun"
            :initial-targets="summary?.rpd_targets ?? []"
            :on-submit="handleRpdSubmit"
        />
    </div>
</template>
