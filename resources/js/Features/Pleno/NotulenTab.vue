<script setup lang="ts">
import { computed, ref } from 'vue';
import { Archive, FileText, Gavel, NotebookPen, Pencil, Plus, Search } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Select from '@/Components/ui/Select.vue';
import Table from '@/Components/ui/Table.vue';
import ArchiveNotulenDialog from '@/Features/Pleno/ArchiveNotulenDialog.vue';
import NotulenFormModal from '@/Features/Pleno/NotulenFormModal.vue';
import RatifyPlenoModal from '@/Features/Pleno/RatifyPlenoModal.vue';
import {
    useNotulen,
    type RatifyNotulenPayload,
    type SaveNotulenPayload,
} from '@/Composables/useNotulen';
import { useKeputusanPleno } from '@/Composables/useKeputusanPleno';
import { useReportVerifications } from '@/Composables/useReportVerifications';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type {
    NotulenItem,
    PelaksanaLookupItem,
    StatusLembar,
    WorkspacePermissions,
} from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const {
    activeTahun,
    filteredItems,
    nomorLembarOptions,
    summary,
    loading,
    error,
    searchQuery,
    statusFilter,
    nomorLembarFilter,
    createNotulen,
    updateNotulen,
    archiveNotulen,
    ratifyNotulen,
} = useNotulen();

const { fetchPelaksanaLookup } = useKeputusanPleno();
const { lembarDocUrl } = useReportVerifications();
const { showToast } = useWorkspaceToast();

const isMaster = computed<boolean>(() => props.permissions.canManageMasterOrAdminUsers);
const canManageNotulen = computed<boolean>(() => props.permissions.canManageData);

const formModalOpen = ref<boolean>(false);
const editingNotulen = ref<NotulenItem | null>(null);

const archiveDialogOpen = ref<boolean>(false);
const archivingNotulen = ref<NotulenItem | null>(null);

const ratifyModalOpen = ref<boolean>(false);
const ratifyingNotulen = ref<NotulenItem | null>(null);
const pelaksanaOptions = ref<PelaksanaLookupItem[]>([]);
const lookupLoading = ref<boolean>(false);
const lookupError = ref<string | null>(null);

function statusBadgeVariant(status: StatusLembar) {
    if (status === 'MASUK PLENO') {
        return 'danger' as const;
    }
    if (status === 'TERHIMPUN LEMBAR PLENO') {
        return 'info' as const;
    }
    return 'warning' as const;
}

function isLocked(item: NotulenItem): boolean {
    return item.status_lembar === 'MASUK PLENO';
}

function openCreateModal(): void {
    editingNotulen.value = null;
    formModalOpen.value = true;
}

function openEditModal(item: NotulenItem): void {
    editingNotulen.value = item;
    formModalOpen.value = true;
}

function openArchiveDialog(item: NotulenItem): void {
    archivingNotulen.value = item;
    archiveDialogOpen.value = true;
}

async function openRatifyModal(item: NotulenItem): Promise<void> {
    ratifyingNotulen.value = item;
    ratifyModalOpen.value = true;
    lookupLoading.value = true;
    lookupError.value = null;

    try {
        pelaksanaOptions.value = await fetchPelaksanaLookup();
    } catch {
        pelaksanaOptions.value = [];
        lookupError.value = 'Daftar pelaksana gagal dimuat. Tutup modal lalu coba kembali.';
    } finally {
        lookupLoading.value = false;
    }
}

async function handleFormSubmit(payload: SaveNotulenPayload, editId: number | null): Promise<void> {
    if (editId !== null) {
        const updated = await updateNotulen(editId, payload);
        showToast(`Notulen ${updated.kode_butir} berhasil diperbarui.`, 'success');
    } else {
        const created = await createNotulen(payload);
        showToast(`Notulen ${created.kode_butir} berhasil dicatat.`, 'success');
    }
}

async function handleConfirmArchive(notulenId: number): Promise<void> {
    await archiveNotulen(notulenId);
    showToast('Notulen berhasil diarsipkan.', 'success');
}

async function handleRatifySubmit(notulenId: number, payload: RatifyNotulenPayload): Promise<void> {
    const result = await ratifyNotulen(notulenId, payload);
    showToast(
        `Notulen disahkan menjadi Keputusan Pleno ${result.keputusan_pleno.kode_pleno}.`,
        'success',
    );
}

function openLembarDoc(nomorLembar?: string | null): void {
    if (activeTahun.value === null) {
        return;
    }

    window.open(lembarDocUrl(activeTahun.value, nomorLembar ?? null), '_blank', 'noopener');
}

function resetFilters(): void {
    searchQuery.value = '';
    statusFilter.value = 'ALL';
    nomorLembarFilter.value = 'ALL';
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Butir Notulen (TA {{ activeTahun ?? '—' }})</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-slate-900 dark:text-white">
                    {{ summary.total }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Dicatat Notulen</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-slate-900 dark:text-white">
                    {{ summary.dicatat }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Terhimpun Lembar Pleno</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-indigo-700 dark:text-indigo-300">
                    {{ summary.terhimpun }}
                </p>
            </Card>
            <Card class="p-4">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Masuk Pleno (Terkunci)</p>
                <p class="mt-1 font-mono tabular-nums font-bold text-xl text-[#881337] dark:text-[#FDA4AF]">
                    {{ summary.masukPleno }}
                </p>
            </Card>
        </div>

        <Card class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 no-print">
            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" />
                    <Input
                        id="searchNotulenInput"
                        v-model="searchQuery"
                        aria-label="Cari kode butir, nomor lembar, pokok bahasan, atau pengusul"
                        placeholder="Cari notulen..."
                        class="pl-9 py-1.5"
                    />
                </div>

                <Select
                    id="filterStatusNotulenSelect"
                    v-model="statusFilter"
                    aria-label="Filter status lembar"
                    class="w-auto min-w-[12rem]"
                >
                    <option value="ALL">Semua Status</option>
                    <option value="DICATAT NOTULEN">DICATAT NOTULEN</option>
                    <option value="TERHIMPUN LEMBAR PLENO">TERHIMPUN LEMBAR PLENO</option>
                    <option value="MASUK PLENO">MASUK PLENO</option>
                </Select>

                <Select
                    id="filterNomorLembarSelect"
                    v-model="nomorLembarFilter"
                    aria-label="Filter nomor lembar pleno"
                    class="w-auto min-w-[12rem]"
                >
                    <option value="ALL">Semua Nomor Lembar</option>
                    <option v-for="nomor in nomorLembarOptions" :key="nomor" :value="nomor">
                        {{ nomor }}
                    </option>
                </Select>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <Button
                    v-if="canManageNotulen"
                    variant="outline"
                    size="sm"
                    title="Unduh Lembar Pleno .DOC ber-QR inline untuk seluruh TA aktif"
                    @click="openLembarDoc()"
                >
                    <FileText class="w-3.5 h-3.5" />
                    <span>.DOC Semua</span>
                </Button>
                <Button
                    v-if="canManageNotulen"
                    variant="default"
                    size="sm"
                    @click="openCreateModal"
                >
                    <Plus class="w-3.5 h-3.5" />
                    <span>Tambah Notulen</span>
                </Button>
            </div>
        </Card>

        <Alert
            variant="warning"
            class="no-print"
        >
            <Gavel class="w-4 h-4 shrink-0 mt-0.5" />
            <span>
                Pengesahan butir menjadi Keputusan Pleno, perubahan instruksi, dan pembukaan kembali
                (reopen) adalah kewenangan khusus <strong>Master</strong>. Ekspor .DOC Lembar Pleno
                ber-QR inline tersedia untuk Master &amp; Admin (per nomor lembar atau seluruh TA).
            </span>
        </Alert>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Kode &amp; Tanggal Catat</th>
                    <th class="py-3 px-4">Nomor Lembar &amp; Pokok Bahasan</th>
                    <th class="py-3 px-4">Pengusul</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center">Keputusan</th>
                    <th class="py-3 px-4 text-center no-print">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && filteredItems.length === 0">
                    <td colspan="6" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat daftar Notulen &amp; Lembar Pleno TA {{ activeTahun ?? '—' }}...
                    </td>
                </tr>
                <tr v-else-if="filteredItems.length === 0">
                    <td colspan="6" class="py-10 px-4">
                        <div class="empty-state-box">
                            <NotebookPen class="w-6 h-6 mx-auto text-[#881337] dark:text-[#FDA4AF]" />
                            <p class="mt-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                                Tidak ada Notulen ditemukan untuk TA {{ activeTahun ?? '—' }}
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Sesuaikan filter pencarian atau catat usulan rapat baru.
                            </p>
                            <div class="mt-3 flex justify-center gap-2">
                                <Button
                                    v-if="searchQuery || statusFilter !== 'ALL' || nomorLembarFilter !== 'ALL'"
                                    variant="outline"
                                    size="sm"
                                    @click="resetFilters"
                                >
                                    Reset Filter
                                </Button>
                                <Button
                                    v-if="canManageNotulen"
                                    variant="default"
                                    size="sm"
                                    @click="openCreateModal"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Tambah Notulen</span>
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
                            {{ item.kode_butir }}
                        </p>
                        <p class="font-mono tabular-nums text-[11px] text-slate-500 dark:text-slate-400">
                            {{ item.tanggal_catat ?? '—' }}
                        </p>
                    </td>
                    <td class="py-3 px-4 max-w-sm">
                        <p class="font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                            {{ item.nomor_lembar }}
                        </p>
                        <p class="font-semibold text-slate-900 dark:text-white leading-snug mt-0.5">
                            {{ item.pokok_bahasan }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ item.catatan_notulen }}
                        </p>
                    </td>
                    <td class="py-3 px-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                        <p class="font-medium">{{ item.pengusul_nama }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.jabatan_pengusul }}</p>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                        <Badge :variant="statusBadgeVariant(item.status_lembar)">
                            {{ item.status_lembar }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 text-center font-mono tabular-nums font-semibold text-slate-700 dark:text-slate-300">
                        {{ item.keputusan_count }}
                    </td>
                    <td class="py-3 px-4 text-center no-print">
                        <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                            <template v-if="canManageNotulen && !isLocked(item)">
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
                                v-if="isMaster && !isLocked(item) && item.keputusan_count === 0"
                                variant="default"
                                size="sm"
                                @click="openRatifyModal(item)"
                            >
                                <Gavel class="w-3 h-3" />
                                <span>Sahkan ke Keputusan Pleno</span>
                            </Button>
                            <Button
                                v-if="canManageNotulen"
                                variant="outline"
                                size="sm"
                                :title="`Unduh Lembar Pleno .DOC ber-QR untuk ${item.nomor_lembar}`"
                                @click="openLembarDoc(item.nomor_lembar)"
                            >
                                <FileText class="w-3 h-3" />
                                <span>.DOC ber-QR</span>
                            </Button>
                            <span
                                v-if="isLocked(item)"
                                class="text-[11px] text-slate-400 dark:text-slate-500"
                            >
                                Terkunci — MASUK PLENO
                            </span>
                            <span
                                v-else-if="!canManageNotulen"
                                class="text-[11px] text-slate-400 dark:text-slate-500"
                            >
                                Hanya Baca
                            </span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </Table>

        <NotulenFormModal
            v-model:open="formModalOpen"
            :editing-notulen="editingNotulen"
            :active-tahun="activeTahun"
            :on-submit="handleFormSubmit"
        />

        <ArchiveNotulenDialog
            v-model:open="archiveDialogOpen"
            :notulen="archivingNotulen"
            :on-confirm-archive="handleConfirmArchive"
        />

        <RatifyPlenoModal
            v-model:open="ratifyModalOpen"
            :notulen="ratifyingNotulen"
            :pelaksana-options="pelaksanaOptions"
            :lookup-loading="lookupLoading"
            :lookup-error="lookupError"
            :on-submit="handleRatifySubmit"
        />
    </div>
</template>
