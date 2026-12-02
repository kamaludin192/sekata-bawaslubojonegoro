<script setup lang="ts">
import { ref } from 'vue';
import { Archive, Compass, Pencil, Plus, Search } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Select from '@/Components/ui/Select.vue';
import Table from '@/Components/ui/Table.vue';
import ArchiveProgramKerjaDialog from '@/Features/ProgramKerja/ArchiveProgramKerjaDialog.vue';
import ProgramKerjaFormModal from '@/Features/ProgramKerja/ProgramKerjaFormModal.vue';
import {
    useProgramKerja,
    type SaveProgramKerjaPayload,
} from '@/Composables/useProgramKerja';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type { ProgramKerjaItem, ProgramStatus, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const {
    activeTahun,
    filteredPrograms,
    summary,
    loading,
    error,
    searchQuery,
    statusFilter,
    createProgram,
    updateProgram,
    archiveProgram,
} = useProgramKerja();

const { showToast } = useWorkspaceToast();

const formModalOpen = ref<boolean>(false);
const editingProgram = ref<ProgramKerjaItem | null>(null);

const archiveDialogOpen = ref<boolean>(false);
const archivingProgram = ref<ProgramKerjaItem | null>(null);

function statusBadgeVariant(status: ProgramStatus) {
    if (status === 'TERCAPAI') {
        return 'success' as const;
    }
    if (status === 'BERJALAN') {
        return 'info' as const;
    }
    if (status === 'PERLU ATENSI') {
        return 'danger' as const;
    }
    return 'warning' as const;
}

function openCreateModal(): void {
    editingProgram.value = null;
    formModalOpen.value = true;
}

function openEditModal(program: ProgramKerjaItem): void {
    editingProgram.value = program;
    formModalOpen.value = true;
}

function openArchiveDialog(program: ProgramKerjaItem): void {
    archivingProgram.value = program;
    archiveDialogOpen.value = true;
}

async function handleFormSubmit(
    payload: SaveProgramKerjaPayload,
    editId: number | null,
): Promise<void> {
    if (editId !== null) {
        const updated = await updateProgram(editId, payload);
        showToast(`Program Kerja ${updated.kode_program} berhasil diperbarui.`, 'success');
    } else {
        const created = await createProgram(payload);
        showToast(`Program Kerja ${created.kode_program} berhasil ditambahkan.`, 'success');
    }
}

async function handleConfirmArchive(programId: number): Promise<void> {
    await archiveProgram(programId);
    showToast('Program Kerja berhasil diarsipkan.', 'success');
}

function resetFilters(): void {
    searchQuery.value = '';
    statusFilter.value = 'ALL';
}
</script>

<template>
    <div class="space-y-4">
        <!-- Ringkasan KPI Dimensi 1 -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Program (TA {{ activeTahun ?? '—' }})</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-slate-900 dark:text-white">
                    {{ summary.total }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Rata-rata Capaian</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-[#881337] dark:text-[#FDA4AF]">
                    {{ summary.avgCapaian }}%
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Status Tercapai</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-emerald-700 dark:text-emerald-300">
                    {{ summary.tercapaiCount }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Perlu Atensi</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-rose-700 dark:text-rose-300">
                    {{ summary.perluAtensiCount }}
                </p>
            </Card>
        </div>

        <!-- Toolbar Filter & Aksi -->
        <Card class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 no-print">
            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" />
                    <Input
                        id="searchProgramInput"
                        v-model="searchQuery"
                        aria-label="Cari kode, nama program, atau penanggung jawab"
                        placeholder="Cari kode atau nama program..."
                        class="pl-9 py-1.5"
                    />
                </div>

                <Select
                    id="filterStatusProgramSelect"
                    v-model="statusFilter"
                    aria-label="Filter status program kerja"
                    class="w-auto min-w-[11rem]"
                >
                    <option value="ALL">Semua Status</option>
                    <option value="PERENCANAAN">PERENCANAAN</option>
                    <option value="BERJALAN">BERJALAN</option>
                    <option value="TERCAPAI">TERCAPAI</option>
                    <option value="PERLU ATENSI">PERLU ATENSI</option>
                </Select>
            </div>

            <Button
                v-if="props.permissions.canManageData"
                variant="default"
                size="sm"
                class="shrink-0"
                @click="openCreateModal"
            >
                <Plus class="w-3.5 h-3.5" />
                <span>Tambah Program</span>
            </Button>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <!-- Tabel Program Kerja Responsif -->
        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Kode</th>
                    <th class="py-3 px-4">Program Kerja &amp; Target Output</th>
                    <th class="py-3 px-4">Penanggung Jawab</th>
                    <th class="py-3 px-4 w-44">Capaian</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center">Pos RENJA</th>
                    <th class="py-3 px-4 text-center no-print">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && filteredPrograms.length === 0">
                    <td colspan="7" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat data Program Kerja TA {{ activeTahun ?? '—' }}...
                    </td>
                </tr>
                <tr v-else-if="filteredPrograms.length === 0">
                    <td colspan="7" class="py-10 px-4">
                        <div class="empty-state-box">
                            <Compass class="w-6 h-6 mx-auto text-[#881337] dark:text-[#FDA4AF]" />
                            <p class="mt-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                                Tidak ada Program Kerja ditemukan untuk TA {{ activeTahun ?? '—' }}
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Sesuaikan filter pencarian atau tambahkan sasaran program kerja baru.
                            </p>
                            <div class="mt-3 flex justify-center gap-2">
                                <Button
                                    v-if="searchQuery || statusFilter !== 'ALL'"
                                    variant="outline"
                                    size="sm"
                                    @click="resetFilters"
                                >
                                    Reset Filter
                                </Button>
                                <Button
                                    v-if="props.permissions.canManageData"
                                    variant="default"
                                    size="sm"
                                    @click="openCreateModal"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Tambah Program</span>
                                </Button>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr
                    v-for="item in filteredPrograms"
                    :key="item.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors align-top"
                >
                    <td class="py-3 px-4 font-mono tabular-nums font-bold text-[#881337] dark:text-[#FDA4AF] whitespace-nowrap">
                        {{ item.kode_program }}
                    </td>
                    <td class="py-3 px-4 max-w-sm">
                        <p class="font-semibold text-slate-900 dark:text-white leading-snug">
                            {{ item.nama_program }}
                        </p>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1">
                            <strong>Target:</strong> {{ item.target_output }}
                        </p>
                        <p v-if="item.keterangan" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ item.keterangan }}
                        </p>
                    </td>
                    <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                        {{ item.penanggung_jawab }}
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex items-center justify-between text-[11px] mb-1">
                            <span class="text-slate-500 dark:text-slate-400">Progres</span>
                            <span class="font-mono tabular-nums font-bold text-slate-900 dark:text-white">
                                {{ item.capaian_persen }}%
                            </span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-[#881337] dark:bg-[#FDA4AF] transition-all duration-300"
                                :style="{ width: `${Math.min(100, Math.max(0, item.capaian_persen))}%` }"
                            ></div>
                        </div>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <Badge :variant="statusBadgeVariant(item.status_program)">
                            {{ item.status_program }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 text-center font-mono tabular-nums font-semibold text-slate-700 dark:text-slate-300">
                        {{ item.renja_count }}
                    </td>
                    <td class="py-3 px-4 text-center whitespace-nowrap no-print">
                        <div v-if="props.permissions.canManageData" class="inline-flex items-center gap-1.5">
                            <Button variant="outline" size="sm" @click="openEditModal(item)">
                                <Pencil class="w-3 h-3" />
                                <span>Edit</span>
                            </Button>
                            <Button variant="outline" size="sm" @click="openArchiveDialog(item)">
                                <Archive class="w-3 h-3 text-rose-700 dark:text-rose-300" />
                                <span>Arsip</span>
                            </Button>
                        </div>
                        <span v-else class="text-[11px] text-slate-400 dark:text-slate-500">
                            Hanya Baca
                        </span>
                    </td>
                </tr>
            </tbody>
        </Table>

        <ProgramKerjaFormModal
            v-model:open="formModalOpen"
            :editing-program="editingProgram"
            :active-tahun="activeTahun"
            :on-submit="handleFormSubmit"
        />

        <ArchiveProgramKerjaDialog
            v-model:open="archiveDialogOpen"
            :program="archivingProgram"
            :on-confirm-archive="handleConfirmArchive"
        />
    </div>
</template>
