<script setup lang="ts">
import { ref } from 'vue';
import { AlertCircle, CalendarPlus, CheckCircle2, Pencil } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import { useJadwal } from '@/Composables/useJadwal';
import { useProgramKerja } from '@/Composables/useProgramKerja';
import {
    useRenja,
    type CreateRenjaPayload,
    type UpdateRenjaPayload,
} from '@/Composables/useRenja';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import RenjaFormModal from '@/Features/Renja/RenjaFormModal.vue';
import { splitDateParts } from '@/lib/formatters';
import { renjaStatusBadgeVariant } from '@/lib/renjaBadges';
import type { RenjaKegiatanItem, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const { programs } = useProgramKerja();
const { createRenja, updateRenja } = useRenja();
const { activeTahun, scheduled, unscheduled, loading, error } = useJadwal();
const { showToast } = useWorkspaceToast();

const modalOpen = ref<boolean>(false);
const editingRenja = ref<RenjaKegiatanItem | null>(null);
const focusField = ref<'tanggal_kegiatan' | null>(null);

function openDateShortcut(item: RenjaKegiatanItem): void {
    editingRenja.value = item;
    focusField.value = 'tanggal_kegiatan';
    modalOpen.value = true;
}

async function handleCreateSubmit(payload: CreateRenjaPayload): Promise<void> {
    await createRenja(payload);
}

async function handleUpdateSubmit(renjaId: number, payload: UpdateRenjaPayload): Promise<void> {
    const updated = await updateRenja(renjaId, payload);
    showToast(`Jadwal kegiatan ${updated.kode_kegiatan} berhasil diperbarui.`, 'success');
}
</script>

<template>
    <div class="space-y-4">
        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Agenda Terjadwal Kronologis -->
            <Card class="lg:col-span-8 p-6">
                <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                            Agenda Kegiatan Terjadwal
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Daftar kegiatan RENJA dengan tanggal pelaksanaan definitif (urut kronologis).
                        </p>
                    </div>
                    <Badge variant="default" class="font-mono tabular-nums">
                        TA {{ activeTahun ?? '—' }}
                    </Badge>
                </div>

                <div v-if="loading && scheduled.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Memuat jadwal kegiatan...
                </div>

                <div v-else-if="scheduled.length === 0" class="mt-4 empty-state-box">
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Belum ada kegiatan terjadwal pada Tahun Anggaran {{ activeTahun ?? '—' }}.
                    </p>
                </div>

                <div v-else class="divide-y divide-slate-200/70 dark:divide-slate-800 mt-2">
                    <div
                        v-for="item in scheduled"
                        :key="item.id"
                        class="py-3.5 first:pt-2 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="px-3 py-2 rounded-lg bg-[#881337] text-white text-center shrink-0 min-w-[4.75rem]">
                                <span class="block font-mono tabular-nums text-[10px] text-amber-300">
                                    {{ splitDateParts(item.tanggal_kegiatan || '').yearMonth }}
                                </span>
                                <span class="block font-mono tabular-nums font-bold text-sm leading-tight">
                                    {{ splitDateParts(item.tanggal_kegiatan || '').day }}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <h3 class="font-semibold text-xs text-slate-900 dark:text-white leading-snug">
                                    {{ item.nama_kegiatan }}
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    <span class="font-mono text-[#881337] dark:text-[#FDA4AF] font-semibold">{{ item.kode_kegiatan }}</span>
                                    • {{ item.kelompok_anggaran }} • {{ item.tipe_kegiatan }}
                                    <span v-if="item.program"> • {{ item.program.kode_program }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <Badge :variant="renjaStatusBadgeVariant(item.status_kegiatan)">
                                {{ item.status_kegiatan }}
                            </Badge>
                            <Button
                                v-if="props.permissions.canManageData"
                                variant="outline"
                                size="sm"
                                title="Ubah Tanggal Pelaksanaan"
                                @click="openDateShortcut(item)"
                            >
                                <Pencil class="w-3 h-3" />
                                <span>Ubah Tanggal</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- Pos Belum Memiliki Tanggal + Pintasan Lengkapi Tanggal -->
            <div class="lg:col-span-4 rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50/50 dark:bg-[#111827] p-5 shadow-xs space-y-4">
                <div class="flex items-start gap-2.5">
                    <AlertCircle class="w-4 h-4 text-amber-700 dark:text-amber-300 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                            Belum Memiliki Tanggal
                        </h2>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-relaxed">
                            Pos anggaran rutin atau kegiatan dengan tanggal kosong. Lengkapi jadwal langsung melalui modal Edit RENJA (pagu tetap terkunci).
                        </p>
                    </div>
                </div>

                <div v-if="unscheduled.length === 0" class="rounded-lg border border-emerald-200 dark:border-emerald-700/40 bg-emerald-50/70 dark:bg-emerald-950/20 p-3 flex items-center gap-2 text-xs text-emerald-800 dark:text-emerald-200">
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>Seluruh kegiatan TA {{ activeTahun ?? '—' }} sudah memiliki tanggal definitif.</span>
                </div>

                <div v-else class="divide-y divide-amber-200/70 dark:divide-slate-800">
                    <div
                        v-for="item in unscheduled"
                        :key="item.id"
                        class="py-3 first:pt-0 last:pb-0 space-y-2"
                    >
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-mono font-bold text-amber-900 dark:text-amber-300">
                                {{ item.kode_kegiatan }}
                            </span>
                            <span class="font-semibold text-amber-800 dark:text-amber-200">
                                {{ item.kelompok_anggaran }}
                            </span>
                        </div>

                        <p class="text-xs font-medium text-slate-800 dark:text-slate-100 leading-snug">
                            {{ item.nama_kegiatan }}
                        </p>

                        <Button
                            v-if="props.permissions.canManageData"
                            variant="outline"
                            size="sm"
                            class="w-full"
                            @click="openDateShortcut(item)"
                        >
                            <CalendarPlus class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
                            <span>Lengkapi Tanggal</span>
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <RenjaFormModal
            v-model:open="modalOpen"
            :editing-renja="editingRenja"
            :active-tahun="activeTahun"
            :programs="programs"
            :focus-field="focusField"
            :on-submit-create="handleCreateSubmit"
            :on-submit-update="handleUpdateSubmit"
        />
    </div>
</template>
