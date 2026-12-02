<script setup lang="ts">
import { onMounted } from 'vue';
import { ChevronLeft, ChevronRight, RefreshCw, Search } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Table from '@/Components/ui/Table.vue';
import { useAuditLogs } from '@/Composables/useAuditLogs';
import type { WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const { logs, meta, loading, error, actionFilter, fetchLogs } = useAuditLogs();

function formatJsonSummary(value: Record<string, unknown> | null): string {
    if (!value || Object.keys(value).length === 0) {
        return '—';
    }
    try {
        const text = JSON.stringify(value);
        return text.length > 120 ? `${text.slice(0, 120)}...` : text;
    } catch {
        return '—';
    }
}

function formatTimestamp(iso: string | null): string {
    if (!iso) {
        return '—';
    }
    return iso.replace('T', ' ').slice(0, 19);
}

onMounted(() => {
    fetchLogs(1);
});
</script>

<template>
    <div class="space-y-4">
        <Card class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                    Rekaman Audit Aktivitas (*Append-Only*)
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{
                        props.permissions.canViewSensitiveAuditLogs
                            ? 'Mode Master: menampilkan seluruh log autentikasi, keamanan, dan mutasi domain.'
                            : 'Mode Admin: menampilkan log operasional domain non-sensitif.'
                    }}
                </p>
            </div>

            <form class="flex flex-wrap items-center gap-2" @submit.prevent="fetchLogs(1)">
                <div class="relative w-56">
                    <Input
                        id="auditActionFilterInput"
                        v-model="actionFilter"
                        aria-label="Filter kode aksi audit"
                        placeholder="Filter action (mis. user.created)"
                        class="font-mono text-xs py-1.5"
                    />
                </div>
                <Button type="submit" variant="outline" size="sm" :disabled="loading">
                    <Search class="w-3.5 h-3.5" />
                    <span>Cari</span>
                </Button>
                <Button variant="ghost" size="sm" :disabled="loading" @click="actionFilter = ''; fetchLogs(1)">
                    <RefreshCw class="w-3.5 h-3.5" />
                    <span>Muat Ulang</span>
                </Button>
            </form>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table compact>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Waktu</th>
                    <th class="py-3 px-4">Pelaku</th>
                    <th class="py-3 px-4">Aksi</th>
                    <th class="py-3 px-4">Entitas</th>
                    <th class="py-3 px-4">IP Address</th>
                    <th class="py-3 px-4">Snapshot Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && logs.length === 0">
                    <td colspan="6" class="py-8 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat rekaman audit...
                    </td>
                </tr>
                <tr v-else-if="logs.length === 0">
                    <td colspan="6" class="py-8 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada catatan audit yang sesuai filter.
                    </td>
                </tr>
                <tr
                    v-for="entry in logs"
                    :key="entry.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors align-top"
                >
                    <td class="py-2.5 px-4 font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-300 whitespace-nowrap">
                        {{ formatTimestamp(entry.created_at) }}
                    </td>
                    <td class="py-2.5 px-4">
                        <p class="font-mono text-[11px] text-slate-800 dark:text-slate-200">
                            {{ entry.user_email_snapshot }}
                        </p>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">
                            {{ entry.user_role_snapshot }}
                        </span>
                    </td>
                    <td class="py-2.5 px-4">
                        <Badge variant="rose" class="font-mono text-[10px]">
                            {{ entry.action }}
                        </Badge>
                    </td>
                    <td class="py-2.5 px-4 font-mono text-[11px] text-slate-700 dark:text-slate-300 whitespace-nowrap">
                        {{ entry.entity_type ? `${entry.entity_type}#${entry.entity_id ?? '-'}` : '—' }}
                    </td>
                    <td class="py-2.5 px-4 font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-400 whitespace-nowrap">
                        {{ entry.ip_address }}
                    </td>
                    <td class="py-2.5 px-4 font-mono text-[10px] text-slate-600 dark:text-slate-300 max-w-xs break-all">
                        <div v-if="entry.old_values">
                            <span class="font-bold text-rose-700 dark:text-rose-300">before:</span>
                            {{ formatJsonSummary(entry.old_values) }}
                        </div>
                        <div v-if="entry.new_values">
                            <span class="font-bold text-emerald-700 dark:text-emerald-300">after:</span>
                            {{ formatJsonSummary(entry.new_values) }}
                        </div>
                        <span v-if="!entry.old_values && !entry.new_values">—</span>
                    </td>
                </tr>
            </tbody>
        </Table>

        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
            <span class="font-mono tabular-nums">
                Halaman {{ meta.current_page }} dari {{ meta.last_page }} (Total {{ meta.total }} entri)
            </span>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="loading || meta.current_page <= 1"
                    @click="fetchLogs(meta.current_page - 1)"
                >
                    <ChevronLeft class="w-3.5 h-3.5" />
                    <span>Sebelumnya</span>
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="loading || meta.current_page >= meta.last_page"
                    @click="fetchLogs(meta.current_page + 1)"
                >
                    <span>Berikutnya</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                </Button>
            </div>
        </div>
    </div>
</template>
