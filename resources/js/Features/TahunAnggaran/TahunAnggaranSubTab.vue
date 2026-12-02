<script setup lang="ts">
import { ref } from 'vue';
import { CalendarPlus, Pencil } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Table from '@/Components/ui/Table.vue';
import TahunAnggaranFormModal from '@/Features/TahunAnggaran/TahunAnggaranFormModal.vue';
import {
    useTahunAnggaran,
    type CreateTahunAnggaranPayload,
    type UpdateTahunAnggaranPayload,
} from '@/Composables/useTahunAnggaran';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type { TahunAnggaranItem, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const { items, loading, error, createTahunAnggaran, updateTahunAnggaran } = useTahunAnggaran();
const { showToast } = useWorkspaceToast();

const modalOpen = ref<boolean>(false);
const editingItem = ref<TahunAnggaranItem | null>(null);

function statusBadgeVariant(status: TahunAnggaranItem['status']) {
    if (status === 'AKTIF') {
        return 'success' as const;
    }
    if (status === 'ARSIP') {
        return 'warning' as const;
    }
    return 'info' as const;
}

function openCreate(): void {
    editingItem.value = null;
    modalOpen.value = true;
}

function openEdit(item: TahunAnggaranItem): void {
    editingItem.value = item;
    modalOpen.value = true;
}

async function handleCreate(payload: CreateTahunAnggaranPayload): Promise<void> {
    const created = await createTahunAnggaran(payload);
    showToast(`Tahun Anggaran ${created.tahun} berhasil ditambahkan beserta 12 target RPD.`, 'success');
}

async function handleUpdate(tahun: number, payload: UpdateTahunAnggaranPayload): Promise<void> {
    const updated = await updateTahunAnggaran(tahun, payload);
    showToast(`Tahun Anggaran ${updated.tahun} (${updated.status}) berhasil diperbarui.`, 'success');
}
</script>

<template>
    <div class="space-y-4">
        <Card class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                    Tata Kelola Tahun Anggaran Dinamis
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Pembuatan TA baru otomatis menginisialisasi 12 bulan Target RPD awal. TA berstatus ARSIP tetap dapat diedit dengan audit before/after.
                </p>
            </div>
            <Button
                v-if="props.permissions.canManageTahunAnggaran"
                variant="default"
                size="sm"
                class="shrink-0"
                @click="openCreate"
            >
                <CalendarPlus class="w-3.5 h-3.5" />
                <span>Tambah Tahun Anggaran</span>
            </Button>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Tahun</th>
                    <th class="py-3 px-4">Label Tampilan</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && items.length === 0">
                    <td colspan="4" class="py-8 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat daftar Tahun Anggaran...
                    </td>
                </tr>
                <tr
                    v-for="item in items"
                    :key="item.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors"
                >
                    <td class="py-3 px-4 font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ item.tahun }}
                    </td>
                    <td class="py-3 px-4 font-medium text-slate-800 dark:text-slate-200">
                        {{ item.label }}
                    </td>
                    <td class="py-3 px-4">
                        <Badge :variant="statusBadgeVariant(item.status)">
                            {{ item.status }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <Button
                            v-if="props.permissions.canManageTahunAnggaran"
                            variant="outline"
                            size="sm"
                            @click="openEdit(item)"
                        >
                            <Pencil class="w-3 h-3" />
                            <span>Edit Status / Label</span>
                        </Button>
                        <span v-else class="text-[11px] text-slate-400">Hanya Baca</span>
                    </td>
                </tr>
            </tbody>
        </Table>

        <TahunAnggaranFormModal
            v-model:open="modalOpen"
            :editing-item="editingItem"
            :on-submit-create="handleCreate"
            :on-submit-update="handleUpdate"
        />
    </div>
</template>
