<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Laptop, LogOut, ShieldCheck } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Table from '@/Components/ui/Table.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { useDeviceSessions } from '@/Composables/useDeviceSessions';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';

const { sessions, loading, error, fetchSessions, logoutOtherDevices } = useDeviceSessions();
const { showToast } = useWorkspaceToast();

const dialogOpen = ref<boolean>(false);
const currentPassword = ref<string>('');
const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const modalError = ref<string | null>(null);

const otherSessionCount = computed<number>(
    () => sessions.value.filter((session) => !session.is_current).length,
);

function openLogoutOthersModal(): void {
    currentPassword.value = '';
    errors.value = {};
    modalError.value = null;
    dialogOpen.value = true;
}

async function submitLogoutOthers(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    modalError.value = null;

    try {
        const revoked = await logoutOtherDevices(currentPassword.value);
        dialogOpen.value = false;
        showToast(`${revoked} sesi perangkat lain berhasil dihentikan.`, 'success');
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            modalError.value = extractErrorMessage(err);
        }
    } finally {
        submitting.value = false;
    }
}

function formatActivity(iso: string): string {
    return iso.replace('T', ' ').slice(0, 19);
}

onMounted(() => {
    fetchSessions();
});
</script>

<template>
    <div class="space-y-4">
        <Card class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-700/40 flex items-center justify-center text-[#881337] dark:text-[#FDA4AF] shrink-0">
                    <ShieldCheck class="w-4 h-4" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                        Sesi Perangkat Saya
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Daftar sesi aktif terenkripsi pada tabel SQLite. Hentikan sesi lama jika Anda sempat masuk dari komputer bersama.
                    </p>
                </div>
            </div>

            <Button
                variant="outline"
                size="sm"
                class="shrink-0"
                :disabled="otherSessionCount === 0"
                @click="openLogoutOthersModal"
            >
                <LogOut class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
                <span>Keluar dari Semua Perangkat Lain</span>
            </Button>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">Perangkat / User Agent</th>
                    <th class="py-3 px-4">Alamat IP</th>
                    <th class="py-3 px-4">Aktivitas Terakhir</th>
                    <th class="py-3 px-4">Status Sesi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && sessions.length === 0">
                    <td colspan="4" class="py-6 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat daftar sesi perangkat...
                    </td>
                </tr>
                <tr
                    v-for="session in sessions"
                    :key="session.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors"
                >
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2">
                            <Laptop class="w-4 h-4 text-slate-400 shrink-0" />
                            <span class="text-xs text-slate-800 dark:text-slate-200 break-all">
                                {{ session.user_agent || 'Peramban Tidak Dikenal' }}
                            </span>
                        </div>
                    </td>
                    <td class="py-3 px-4 font-mono tabular-nums text-[11px] text-slate-700 dark:text-slate-300 whitespace-nowrap">
                        {{ session.ip_address || '—' }}
                    </td>
                    <td class="py-3 px-4 font-mono tabular-nums text-[11px] text-slate-600 dark:text-slate-400 whitespace-nowrap">
                        {{ formatActivity(session.last_activity) }}
                    </td>
                    <td class="py-3 px-4">
                        <Badge v-if="session.is_current" variant="success">Sesi Saat Ini</Badge>
                        <Badge v-else variant="default">Perangkat Lain</Badge>
                    </td>
                </tr>
            </tbody>
        </Table>

        <Dialog
            v-model:open="dialogOpen"
            title="Hentikan Sesi Perangkat Lain"
            description="Masukkan kata sandi Anda saat ini untuk mencabut seluruh sesi login pada perangkat lain."
        >
            <form class="space-y-3.5 text-xs" @submit.prevent="submitLogoutOthers">
                <Alert v-if="modalError" variant="error" role="alert">
                    <span>{{ modalError }}</span>
                </Alert>

                <div>
                    <Label for="logoutOthersPassword">Kata Sandi Saat Ini *</Label>
                    <Input
                        id="logoutOthersPassword"
                        v-model="currentPassword"
                        type="password"
                        required
                        autocomplete="current-password"
                        :invalid="Boolean(firstFieldError(errors, 'current_password'))"
                    />
                    <p v-if="firstFieldError(errors, 'current_password')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'current_password') }}
                    </p>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                    <Button variant="outline" size="sm" :disabled="submitting" @click="dialogOpen = false">
                        Batal
                    </Button>
                    <Button type="submit" variant="destructive" size="sm" :disabled="submitting">
                        {{ submitting ? 'Memproses...' : 'Hentikan Semua Sesi Lain' }}
                    </Button>
                </div>
            </form>
        </Dialog>
    </div>
</template>
