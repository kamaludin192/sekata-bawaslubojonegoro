<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    Archive,
    ClipboardCheck,
    Download,
    Eye,
    FileText,
    Gavel,
    LockOpen,
    Paperclip,
    Pencil,
    Plus,
    Search,
} from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Select from '@/Components/ui/Select.vue';
import Table from '@/Components/ui/Table.vue';
import ArchiveKeputusanPlenoDialog from '@/Features/Pleno/ArchiveKeputusanPlenoDialog.vue';
import KeputusanPlenoFormModal from '@/Features/Pleno/KeputusanPlenoFormModal.vue';
import PlenoFollowUpModal from '@/Features/Pleno/PlenoFollowUpModal.vue';
import ReopenPlenoDialog from '@/Features/Pleno/ReopenPlenoDialog.vue';
import {
    useKeputusanPleno,
    type ReportProgressPayload,
    type SaveKeputusanPlenoPayload,
} from '@/Composables/useKeputusanPleno';
import { useReportVerifications } from '@/Composables/useReportVerifications';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type {
    KeputusanPlenoItem,
    PelaksanaLookupItem,
    StatusPleno,
    WorkspacePermissions,
} from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const {
    activeTahun,
    filteredItems,
    nomorSidangOptions,
    summary,
    loading,
    error,
    searchQuery,
    statusFilter,
    nomorSidangFilter,
    createKeputusan,
    updateKeputusan,
    archiveKeputusan,
    reopenKeputusan,
    reportProgress,
    uploadBukti,
    buktiUrl,
    fetchPelaksanaLookup,
} = useKeputusanPleno();

const { showToast } = useWorkspaceToast();
const { beritaAcaraDocUrl } = useReportVerifications();

const canExportDoc = computed<boolean>(() => props.permissions.canManageData);

const isMaster = computed<boolean>(() => props.permissions.canManageMasterOrAdminUsers);

const formModalOpen = ref<boolean>(false);
const editingKeputusan = ref<KeputusanPlenoItem | null>(null);
const pelaksanaOptions = ref<PelaksanaLookupItem[]>([]);
const lookupLoading = ref<boolean>(false);

const followUpModalOpen = ref<boolean>(false);
const followUpItem = ref<KeputusanPlenoItem | null>(null);

const reopenDialogOpen = ref<boolean>(false);
const reopeningItem = ref<KeputusanPlenoItem | null>(null);

const archiveDialogOpen = ref<boolean>(false);
const archivingItem = ref<KeputusanPlenoItem | null>(null);

function statusBadgeVariant(status: StatusPleno) {
    if (status === 'SELESAI') {
        return 'success' as const;
    }
    if (status === 'PROSES') {
        return 'warning' as const;
    }
    return 'danger' as const;
}

function canReport(item: KeputusanPlenoItem): boolean {
    return (isMaster.value || item.is_mine) && item.status_tindak_lanjut !== 'SELESAI';
}

function canEditOrArchive(item: KeputusanPlenoItem): boolean {
    return (
        isMaster.value &&
        item.status_tindak_lanjut !== 'SELESAI' &&
        !item.has_lampiran_bukti
    );
}

async function ensurePelaksanaLookup(): Promise<void> {
    lookupLoading.value = true;

    try {
        pelaksanaOptions.value = await fetchPelaksanaLookup();
    } catch {
        pelaksanaOptions.value = [];
        showToast('Daftar pelaksana gagal dimuat. Periksa koneksi lalu coba kembali.', 'warning');
    } finally {
        lookupLoading.value = false;
    }
}

async function openCreateModal(): Promise<void> {
    editingKeputusan.value = null;
    await ensurePelaksanaLookup();
    formModalOpen.value = true;
}

async function openEditModal(item: KeputusanPlenoItem): Promise<void> {
    editingKeputusan.value = item;
    await ensurePelaksanaLookup();
    formModalOpen.value = true;
}

function openFollowUpModal(item: KeputusanPlenoItem): void {
    followUpItem.value = item;
    followUpModalOpen.value = true;
}

function openReopenDialog(item: KeputusanPlenoItem): void {
    reopeningItem.value = item;
    reopenDialogOpen.value = true;
}

function openArchiveDialog(item: KeputusanPlenoItem): void {
    archivingItem.value = item;
    archiveDialogOpen.value = true;
}

async function handleFormSubmit(
    payload: SaveKeputusanPlenoPayload,
    editId: number | null,
): Promise<void> {
    if (editId !== null) {
        const updated = await updateKeputusan(editId, payload);
        showToast(`Keputusan Pleno ${updated.kode_pleno} berhasil diperbarui.`, 'success');
    } else {
        const created = await createKeputusan(payload);
        showToast(`Keputusan Pleno ${created.kode_pleno} berhasil dibuat.`, 'success');
    }
}

async function handleFollowUpSubmit(
    keputusanId: number,
    payload: ReportProgressPayload,
    file: File | null,
): Promise<void> {
    // Upload bukti first: once progress is reported as SELESAI, the
    // server locks any further bukti upload on the item.
    if (file !== null) {
        await uploadBukti(keputusanId, file);
    }

    const updated = await reportProgress(keputusanId, payload);
    showToast(`Tindak lanjut ${updated.kode_pleno} tercatat berstatus ${updated.status_tindak_lanjut}.`, 'success');
}

async function handleConfirmReopen(keputusanId: number, alasan: string): Promise<void> {
    const updated = await reopenKeputusan(keputusanId, alasan);
    showToast(`Keputusan Pleno ${updated.kode_pleno} dibuka kembali dan berstatus PROSES.`, 'success');
}

async function handleConfirmArchive(keputusanId: number): Promise<void> {
    await archiveKeputusan(keputusanId);
    showToast('Keputusan Pleno berhasil diarsipkan.', 'success');
}

function openBukti(item: KeputusanPlenoItem, download: boolean): void {
    window.open(buktiUrl(item.id, download), '_blank', 'noopener');
}

function openBeritaDoc(nomorSidang?: string | null): void {
    if (activeTahun.value === null) {
        return;
    }

    window.open(beritaAcaraDocUrl(activeTahun.value, nomorSidang ?? null), '_blank', 'noopener');
}

function resetFilters(): void {
    searchQuery.value = '';
    statusFilter.value = 'ALL';
    nomorSidangFilter.value = 'ALL';
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Keputusan (TA {{ activeTahun ?? '—' }})</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-slate-900 dark:text-white">
                    {{ summary.total }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Belum Selesai</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-rose-700 dark:text-rose-300">
                    {{ summary.belumSelesai }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Proses</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-amber-700 dark:text-amber-300">
                    {{ summary.proses }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Selesai</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-emerald-700 dark:text-emerald-300">
                    {{ summary.selesai }}
                </p>
            </Card>
            <Card class="p-4 border-[#881337]/30 dark:border-[#FDA4AF]/30">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Tugas Aktif Milik Saya</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-[#881337] dark:text-[#FDA4AF]">
                    {{ summary.milikSaya }}
                </p>
            </Card>
        </div>

        <Card class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 no-print">
            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" />
                    <Input
                        id="searchKeputusanInput"
                        v-model="searchQuery"
                        aria-label="Cari kode pleno, nomor sidang, isi keputusan, atau pelaksana"
                        placeholder="Cari keputusan pleno..."
                        class="pl-9 py-1.5"
                    />
                </div>

                <Select
                    id="filterStatusKeputusanSelect"
                    v-model="statusFilter"
                    aria-label="Filter status tindak lanjut"
                    class="w-auto min-w-[12rem]"
                >
                    <option value="ALL">Semua Status</option>
                    <option value="BELUM SELESAI">BELUM SELESAI</option>
                    <option value="PROSES">PROSES</option>
                    <option value="SELESAI">SELESAI</option>
                </Select>

                <Select
                    id="filterNomorSidangSelect"
                    v-model="nomorSidangFilter"
                    aria-label="Filter nomor sidang"
                    class="w-auto min-w-[12rem]"
                >
                    <option value="ALL">Semua Nomor Sidang</option>
                    <option v-for="nomor in nomorSidangOptions" :key="nomor" :value="nomor">
                        {{ nomor }}
                    </option>
                </Select>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <Button
                    v-if="canExportDoc"
                    variant="outline"
                    size="sm"
                    title="Unduh Berita Acara Pleno .DOC ber-QR inline untuk seluruh TA aktif"
                    @click="openBeritaDoc()"
                >
                    <FileText class="w-3.5 h-3.5" />
                    <span>.DOC Semua</span>
                </Button>
                <Button
                    v-if="isMaster"
                    variant="default"
                    size="sm"
                    @click="openCreateModal"
                >
                    <Plus class="w-3.5 h-3.5" />
                    <span>Tambah Keputusan</span>
                </Button>
            </div>
        </Card>

        <Alert variant="warning" class="no-print">
            <Gavel class="w-4 h-4 shrink-0 mt-0.5" />
            <span>
                Pembuatan, penyuntingan instruksi, pengarsipan, dan <strong>reopen</strong> adalah kewenangan
                khusus <strong>Master</strong>. Pelaksana melaporkan progres dan mengunggah bukti privat
                selama status belum SELESAI.
            </span>
        </Alert>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Kode &amp; Nomor Sidang</th>
                    <th class="py-3 px-4">Isi Keputusan</th>
                    <th class="py-3 px-4">Pelaksana</th>
                    <th class="py-3 px-4">Tenggat</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Bukti Privat</th>
                    <th class="py-3 px-4 text-center no-print">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && filteredItems.length === 0">
                    <td colspan="7" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat daftar Keputusan Pleno TA {{ activeTahun ?? '—' }}...
                    </td>
                </tr>
                <tr v-else-if="filteredItems.length === 0">
                    <td colspan="7" class="py-10 px-4">
                        <div class="empty-state-box">
                            <ClipboardCheck class="w-6 h-6 mx-auto text-[#881337] dark:text-[#FDA4AF]" />
                            <p class="mt-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                                Tidak ada Keputusan Pleno ditemukan untuk TA {{ activeTahun ?? '—' }}
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Sahkan butir Notulen pada Tab 5 atau buat instruksi langsung (khusus Master).
                            </p>
                            <div class="mt-3 flex justify-center gap-2">
                                <Button
                                    v-if="searchQuery || statusFilter !== 'ALL' || nomorSidangFilter !== 'ALL'"
                                    variant="outline"
                                    size="sm"
                                    @click="resetFilters"
                                >
                                    Reset Filter
                                </Button>
                                <Button
                                    v-if="isMaster"
                                    variant="default"
                                    size="sm"
                                    @click="openCreateModal"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Tambah Keputusan</span>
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
                    <td class="py-3 px-4 whitespace-nowrap">
                        <p class="font-mono tabular-nums font-bold text-[#881337] dark:text-[#FDA4AF]">
                            {{ item.kode_pleno }}
                        </p>
                        <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            {{ item.nomor_sidang }}
                        </p>
                        <p class="font-mono text-[11px] text-slate-400 dark:text-slate-500">
                            {{ item.tanggal_rapat ?? '—' }}
                        </p>
                    </td>
                    <td class="py-3 px-4 max-w-sm">
                        <p class="font-semibold text-slate-900 dark:text-white leading-snug">
                            {{ item.isi_keputusan }}
                        </p>
                        <p v-if="item.asal_usulan" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Asal: {{ item.asal_usulan }}
                        </p>
                        <p v-if="item.catatan_penyelesaian" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            <strong>Catatan:</strong> {{ item.catatan_penyelesaian }}
                        </p>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <p class="font-medium text-slate-800 dark:text-slate-100">
                            {{ item.pelaksana?.nama_lengkap ?? `Akun #${item.pelaksana_id}` }}
                        </p>
                        <p v-if="item.pelaksana" class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ item.pelaksana.jabatan }}
                        </p>
                        <Badge v-if="item.is_mine" variant="info" class="mt-1">
                            Tugas Saya
                        </Badge>
                    </td>
                    <td class="py-3 px-4 font-mono tabular-nums whitespace-nowrap text-slate-700 dark:text-slate-300">
                        {{ item.tenggat_waktu ?? '—' }}
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <Badge :variant="statusBadgeVariant(item.status_tindak_lanjut)">
                            {{ item.status_tindak_lanjut }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <template v-if="item.has_lampiran_bukti">
                            <p class="text-[11px] font-medium text-slate-700 dark:text-slate-200 max-w-44 truncate" :title="item.lampiran_original_name ?? ''">
                                <Paperclip class="w-3 h-3 inline mr-1" />
                                {{ item.lampiran_original_name ?? 'Lampiran bukti' }}
                            </p>
                            <div class="mt-1.5 flex gap-1.5 no-print">
                                <Button variant="outline" size="sm" @click="openBukti(item, false)">
                                    <Eye class="w-3 h-3" />
                                    <span>Pratinjau</span>
                                </Button>
                                <Button variant="outline" size="sm" @click="openBukti(item, true)">
                                    <Download class="w-3 h-3" />
                                    <span>Unduh</span>
                                </Button>
                            </div>
                        </template>
                        <span v-else class="text-[11px] text-slate-400 dark:text-slate-500">Belum ada</span>
                    </td>
                    <td class="py-3 px-4 text-center no-print">
                        <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                            <Button
                                v-if="canReport(item)"
                                variant="default"
                                size="sm"
                                @click="openFollowUpModal(item)"
                            >
                                <ClipboardCheck class="w-3 h-3" />
                                <span>Lapor Tindak Lanjut</span>
                            </Button>

                            <template v-if="canEditOrArchive(item)">
                                <Button variant="outline" size="sm" @click="openEditModal(item)">
                                    <Pencil class="w-3 h-3" />
                                    <span>Edit</span>
                                </Button>
                                <Button variant="outline" size="sm" @click="openArchiveDialog(item)">
                                    <Archive class="w-3 h-3 text-rose-700 dark:text-rose-300" />
                                    <span>Arsip</span>
                                </Button>
                            </template>

                            <Button
                                v-if="canExportDoc"
                                variant="outline"
                                size="sm"
                                :title="`Unduh Berita Acara .DOC ber-QR untuk ${item.nomor_sidang}`"
                                @click="openBeritaDoc(item.nomor_sidang)"
                            >
                                <FileText class="w-3 h-3" />
                                <span>.DOC ber-QR</span>
                            </Button>

                            <Button
                                v-if="isMaster && item.status_tindak_lanjut === 'SELESAI'"
                                variant="destructive"
                                size="sm"
                                @click="openReopenDialog(item)"
                            >
                                <LockOpen class="w-3 h-3" />
                                <span>Reopen</span>
                            </Button>

                            <span
                                v-if="!canReport(item) && !canEditOrArchive(item) && !canExportDoc && !(isMaster && item.status_tindak_lanjut === 'SELESAI')"
                                class="text-[11px] text-slate-400 dark:text-slate-500"
                            >
                                {{ item.status_tindak_lanjut === 'SELESAI' ? 'Terkunci — SELESAI' : 'Hanya Baca' }}
                            </span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </Table>

        <KeputusanPlenoFormModal
            v-model:open="formModalOpen"
            :editing-keputusan="editingKeputusan"
            :active-tahun="activeTahun"
            :pelaksana-options="pelaksanaOptions"
            :lookup-loading="lookupLoading"
            :on-submit="handleFormSubmit"
        />

        <PlenoFollowUpModal
            v-model:open="followUpModalOpen"
            :keputusan="followUpItem"
            :on-submit="handleFollowUpSubmit"
        />

        <ReopenPlenoDialog
            v-model:open="reopenDialogOpen"
            :keputusan="reopeningItem"
            :on-confirm-reopen="handleConfirmReopen"
        />

        <ArchiveKeputusanPlenoDialog
            v-model:open="archiveDialogOpen"
            :keputusan="archivingItem"
            :on-confirm-archive="handleConfirmArchive"
        />
    </div>
</template>
