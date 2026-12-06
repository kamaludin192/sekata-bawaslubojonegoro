<script setup lang="ts">
import { ref } from 'vue';
import {
    Archive,
    FileDown,
    FileUp,
    Pencil,
    Plus,
    RefreshCcw,
    Rows3,
    Search,
    Table2,
    Wallet,
} from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Select from '@/Components/ui/Select.vue';
import Table from '@/Components/ui/Table.vue';
import {
    useAnggaranActions,
    type RecordRealisasiPayload,
    type RevisiPokPayload,
} from '@/Composables/useAnggaranActions';
import { useProgramKerja } from '@/Composables/useProgramKerja';
import {
    useRenja,
    type CreateRenjaPayload,
    type UpdateRenjaPayload,
} from '@/Composables/useRenja';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import IssueQrButton from '@/Features/Verification/IssueQrButton.vue';
import ImportRenjaExcelModal from '@/Features/Anggaran/ImportRenjaExcelModal.vue';
import RecordRealisasiModal from '@/Features/Anggaran/RecordRealisasiModal.vue';
import RevisiPokModal from '@/Features/Anggaran/RevisiPokModal.vue';
import ArchiveRenjaDialog from '@/Features/Renja/ArchiveRenjaDialog.vue';
import RenjaFormModal from '@/Features/Renja/RenjaFormModal.vue';
import { formatRupiah } from '@/lib/formatters';
import { renjaStatusBadgeVariant, tahapPencairanBadgeVariant } from '@/lib/renjaBadges';
import type { RenjaKegiatanItem, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const { programs } = useProgramKerja();
const {
    activeTahun,
    filteredItems,
    summary,
    loading,
    error,
    searchQuery,
    programFilter,
    kelompokFilter,
    statusFilter,
    fetchRenja,
    createRenja,
    updateRenja,
    archiveRenja,
} = useRenja();
const { revisiPok, recordRealisasi, importRenja, exportRenja } = useAnggaranActions();

const { showToast } = useWorkspaceToast();

const compactDensity = ref<boolean>(false);
const formModalOpen = ref<boolean>(false);
const editingRenja = ref<RenjaKegiatanItem | null>(null);

const archiveDialogOpen = ref<boolean>(false);
const archivingRenja = ref<RenjaKegiatanItem | null>(null);

const revisiModalOpen = ref<boolean>(false);
const revisiTarget = ref<RenjaKegiatanItem | null>(null);

const realisasiModalOpen = ref<boolean>(false);
const realisasiTarget = ref<RenjaKegiatanItem | null>(null);

const importModalOpen = ref<boolean>(false);
const exporting = ref<boolean>(false);

function openCreateModal(): void {
    editingRenja.value = null;
    formModalOpen.value = true;
}

function openEditModal(item: RenjaKegiatanItem): void {
    editingRenja.value = item;
    formModalOpen.value = true;
}

function openArchiveDialog(item: RenjaKegiatanItem): void {
    archivingRenja.value = item;
    archiveDialogOpen.value = true;
}

async function handleCreateSubmit(payload: CreateRenjaPayload): Promise<void> {
    const created = await createRenja(payload);
    showToast(`Pos kegiatan ${created.kode_kegiatan} berhasil ditambahkan.`, 'success');
}

async function handleUpdateSubmit(renjaId: number, payload: UpdateRenjaPayload): Promise<void> {
    const updated = await updateRenja(renjaId, payload);
    showToast(`Rincian ${updated.kode_kegiatan} berhasil diperbarui.`, 'success');
}

async function handleConfirmArchive(renjaId: number): Promise<void> {
    await archiveRenja(renjaId);
    showToast('Pos kegiatan RENJA berhasil diarsipkan.', 'success');
}

function openRevisiModal(item: RenjaKegiatanItem): void {
    revisiTarget.value = item;
    revisiModalOpen.value = true;
}

function openRealisasiModal(item: RenjaKegiatanItem): void {
    realisasiTarget.value = item;
    realisasiModalOpen.value = true;
}

async function handleRevisiSubmit(renjaId: number, payload: RevisiPokPayload): Promise<void> {
    const result = await revisiPok(renjaId, payload);
    await fetchRenja();
    showToast(`Revisi POK ${result.renja.kode_kegiatan} tersimpan; pagu kini ${formatRupiah(result.renja.pagu)}.`, 'success');
}

async function handleRealisasiSubmit(
    renjaId: number,
    payload: RecordRealisasiPayload,
): Promise<void> {
    const result = await recordRealisasi(renjaId, payload);
    await fetchRenja();
    showToast(
        `Realisasi ${result.renja.kode_kegiatan} tersimpan; serapan kini ${formatRupiah(result.renja.serapan)}.`,
        'success',
    );
}

async function handleImportFile(file: File): Promise<{ imported_count: number }> {
    if (activeTahun.value === null) {
        throw new Error('Tahun Anggaran aktif belum ditetapkan.');
    }

    const result = await importRenja(activeTahun.value, file);
    await fetchRenja();
    showToast(
        `Impor RENJA berhasil: ${result.imported_count} pos kegiatan ditambahkan.`,
        'success',
    );

    return result;
}

async function handleExport(): Promise<void> {
    if (activeTahun.value === null) {
        showToast('Tahun Anggaran aktif belum ditetapkan.', 'error');

        return;
    }

    exporting.value = true;

    try {
        await exportRenja(activeTahun.value);
        showToast(`Berkas Rekap RENJA TA ${activeTahun.value} berhasil diunduh.`, 'success');
    } catch (err) {
        showToast(err instanceof Error ? err.message : 'Ekspor RENJA gagal.', 'error');
    } finally {
        exporting.value = false;
    }
}

function resetFilters(): void {
    searchQuery.value = '';
    programFilter.value = 'ALL';
    kelompokFilter.value = 'ALL';
    statusFilter.value = 'ALL';
}
</script>

<template>
    <div class="space-y-4">
        <!-- Ringkasan Anggaran Dimensi 2 -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                    Total Pagu RENJA (TA {{ activeTahun ?? '—' }})
                </p>
                <p class="mt-1 font-mono tabular-nums font-bold text-lg text-slate-900 dark:text-white">
                    {{ formatRupiah(summary.totalPagu) }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ summary.count }} Pos Kegiatan
                </p>
            </Card>

            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Realisasi Terserap</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-lg text-emerald-700 dark:text-emerald-300">
                    {{ formatRupiah(summary.totalSerapan) }}
                </p>
            </Card>

            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Sisa Pagu</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-lg text-slate-900 dark:text-white">
                    {{ formatRupiah(summary.totalSisa) }}
                </p>
            </Card>

            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Potensi Geser</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-lg text-rose-700 dark:text-rose-300">
                    {{ summary.potensiGeserCount }} Pos
                </p>
            </Card>
        </div>

        <!-- Toolbar Filter & Aksi -->
        <Card class="p-4 flex flex-col xl:flex-row gap-3 justify-between items-start xl:items-center no-print">
            <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                <div class="relative flex-1 sm:w-52">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" />
                    <Input
                        id="searchRenjaInput"
                        v-model="searchQuery"
                        aria-label="Cari kode atau kegiatan RENJA"
                        placeholder="Cari kode atau kegiatan..."
                        class="pl-9 py-1.5"
                    />
                </div>

                <Select
                    id="filterProgramRenjaSelect"
                    v-model="programFilter"
                    aria-label="Filter berdasarkan program kerja"
                    class="w-auto max-w-[200px]"
                >
                    <option value="ALL">Semua Program</option>
                    <option v-for="prog in programs" :key="prog.id" :value="String(prog.id)">
                        {{ prog.kode_program }}
                    </option>
                </Select>

                <Select
                    id="filterKelompokRenjaSelect"
                    v-model="kelompokFilter"
                    aria-label="Filter kelompok anggaran"
                    class="w-auto min-w-[10.5rem]"
                >
                    <option value="ALL">Semua Kelompok</option>
                    <option value="Non-Operasional">Non-Operasional</option>
                    <option value="Operasional">Operasional</option>
                </Select>

                <Select
                    id="filterStatusRenjaSelect"
                    v-model="statusFilter"
                    aria-label="Filter status kegiatan RENJA"
                    class="w-auto min-w-[11rem]"
                >
                    <option value="ALL">Semua Status</option>
                    <option value="BERJALAN">BERJALAN</option>
                    <option value="TERLAKSANA DAN TERSERAP">TERLAKSANA DAN TERSERAP</option>
                    <option value="TERLAKSANA BELUM TERSERAP">TERLAKSANA BELUM TERSERAP</option>
                    <option value="BELUM TERLAKSANA">BELUM TERLAKSANA</option>
                    <option value="POTENSI GESER">POTENSI GESER</option>
                </Select>

                <Button
                    variant="outline"
                    size="sm"
                    title="Ubah kerapatan baris tabel"
                    @click="compactDensity = !compactDensity"
                >
                    <Rows3 class="w-3.5 h-3.5" />
                    <span>{{ compactDensity ? 'Standar' : 'Ringkas' }}</span>
                </Button>
            </div>

            <div v-if="props.permissions.canManageData" class="flex flex-wrap items-center gap-2 shrink-0">
                <IssueQrButton
                    :tahun-anggaran="activeTahun"
                    report-type="renja_rekap"
                    label="Cetak QR"
                />
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="exporting || activeTahun === null"
                    title="Unduh rekap RENJA dalam format .XLSX"
                    @click="handleExport"
                >
                    <FileDown class="w-3.5 h-3.5" />
                    <span>{{ exporting ? 'Mengunduh...' : 'Ekspor XLSX' }}</span>
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    title="Impor RENJA dari workbook .XLSX"
                    @click="importModalOpen = true"
                >
                    <FileUp class="w-3.5 h-3.5" />
                    <span>Impor XLSX</span>
                </Button>
                <Button variant="default" size="sm" @click="openCreateModal">
                    <Plus class="w-3.5 h-3.5" />
                    <span>Tambah Kegiatan</span>
                </Button>
            </div>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <!-- Tabel Rincian RENJA -->
        <Table :compact="compactDensity" sticky-header>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Kode</th>
                    <th class="py-3 px-4">Uraian Kegiatan &amp; Program</th>
                    <th class="py-3 px-4">Kelompok / Tipe</th>
                    <th class="py-3 px-4">Jadwal</th>
                    <th class="py-3 px-4 text-right">Pagu (Rp)</th>
                    <th class="py-3 px-4 text-right">Serapan &amp; Progres</th>
                    <th class="py-3 px-4 text-right">Sisa Pagu</th>
                    <th class="py-3 px-4">Tahap Keuangan</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center no-print">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && filteredItems.length === 0">
                    <td colspan="10" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat data RENJA TA {{ activeTahun ?? '—' }}...
                    </td>
                </tr>
                <tr v-else-if="filteredItems.length === 0">
                    <td colspan="10" class="py-10 px-4">
                        <div class="empty-state-box">
                            <Table2 class="w-6 h-6 mx-auto text-[#881337] dark:text-[#FDA4AF]" />
                            <p class="mt-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                                Tidak ada pos kegiatan RENJA untuk filter saat ini
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Atur ulang filter pencarian atau tambahkan kegiatan RENJA baru pada TA {{ activeTahun ?? '—' }}.
                            </p>
                            <div class="mt-3 flex justify-center gap-2">
                                <Button
                                    v-if="searchQuery || programFilter !== 'ALL' || kelompokFilter !== 'ALL' || statusFilter !== 'ALL'"
                                    variant="outline"
                                    size="sm"
                                    @click="resetFilters"
                                >
                                    Reset Filter RENJA
                                </Button>
                                <Button
                                    v-if="props.permissions.canManageData"
                                    variant="default"
                                    size="sm"
                                    @click="openCreateModal"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Tambah Kegiatan</span>
                                </Button>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr
                    v-for="item in filteredItems"
                    :key="item.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors align-top"
                >
                    <td class="py-3 px-4 font-mono tabular-nums font-bold text-[#881337] dark:text-[#FDA4AF] whitespace-nowrap">
                        {{ item.kode_kegiatan }}
                    </td>
                    <td class="py-3 px-4 max-w-xs">
                        <p class="font-semibold text-slate-900 dark:text-white leading-snug">
                            {{ item.nama_kegiatan }}
                        </p>
                        <p v-if="item.program" class="text-[10px] font-mono text-[#881337] dark:text-[#FDA4AF] mt-1">
                            {{ item.program.kode_program }} • {{ item.program.nama_program }}
                        </p>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <p class="font-semibold text-slate-800 dark:text-slate-200">{{ item.kelompok_anggaran }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.tipe_kegiatan }}</p>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <span v-if="item.tanggal_kegiatan" class="font-mono tabular-nums text-slate-700 dark:text-slate-200">
                            {{ item.tanggal_kegiatan }}
                        </span>
                        <Badge v-else variant="warning">Belum ditentukan</Badge>
                    </td>
                    <td class="py-3 px-4 text-right font-mono tabular-nums whitespace-nowrap">
                        <p class="font-semibold text-slate-900 dark:text-white">
                            {{ formatRupiah(item.pagu) }}
                        </p>
                        <p
                            v-if="item.pagu_semula !== item.pagu"
                            class="text-[10px] text-slate-400 dark:text-slate-500 line-through"
                        >
                            Semula {{ formatRupiah(item.pagu_semula) }}
                        </p>
                    </td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                        <p class="font-mono tabular-nums font-medium text-emerald-700 dark:text-emerald-300">
                            {{ formatRupiah(item.serapan) }}
                        </p>
                        <div class="flex items-center justify-end gap-1.5 mt-1">
                            <div class="w-16 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                <div
                                    class="h-full bg-emerald-600 rounded-full"
                                    :style="{ width: `${Math.min(100, Number(item.serapan_persen) || 0)}%` }"
                                ></div>
                            </div>
                            <span class="font-mono tabular-nums text-[10px] text-slate-500 dark:text-slate-400">
                                {{ item.serapan_persen }}%
                            </span>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-right font-mono tabular-nums text-slate-800 dark:text-slate-200 whitespace-nowrap">
                        {{ formatRupiah(item.sisa_pagu) }}
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <Badge :variant="tahapPencairanBadgeVariant(item.tahap_pencairan)">
                            {{ item.tahap_pencairan }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <Badge :variant="renjaStatusBadgeVariant(item.status_kegiatan)">
                            {{ item.status_kegiatan }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 text-center whitespace-nowrap no-print">
                        <div v-if="props.permissions.canManageData" class="inline-flex flex-wrap justify-center gap-1.5 max-w-[240px]">
                            <Button variant="outline" size="sm" @click="openEditModal(item)">
                                <Pencil class="w-3 h-3" />
                                <span>Edit</span>
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                title="Revisi pagu melalui jalur POK"
                                @click="openRevisiModal(item)"
                            >
                                <RefreshCcw class="w-3 h-3 text-amber-700 dark:text-amber-300" />
                                <span>Revisi POK</span>
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                title="Catat realisasi serapan"
                                @click="openRealisasiModal(item)"
                            >
                                <Wallet class="w-3 h-3 text-emerald-700 dark:text-emerald-300" />
                                <span>Realisasi</span>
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

        <RenjaFormModal
            v-model:open="formModalOpen"
            :editing-renja="editingRenja"
            :active-tahun="activeTahun"
            :programs="programs"
            :on-submit-create="handleCreateSubmit"
            :on-submit-update="handleUpdateSubmit"
        />

        <ArchiveRenjaDialog
            v-model:open="archiveDialogOpen"
            :renja="archivingRenja"
            :on-confirm-archive="handleConfirmArchive"
        />

        <RevisiPokModal
            v-model:open="revisiModalOpen"
            :renja="revisiTarget"
            :on-submit="handleRevisiSubmit"
        />

        <RecordRealisasiModal
            v-model:open="realisasiModalOpen"
            :renja="realisasiTarget"
            :on-submit="handleRealisasiSubmit"
        />

        <ImportRenjaExcelModal
            v-model:open="importModalOpen"
            :tahun="activeTahun"
            :on-import="handleImportFile"
        />
    </div>
</template>
