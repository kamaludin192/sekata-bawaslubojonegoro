<script setup lang="ts">
import { ref, watch } from 'vue';
import { Check, Copy, KeyRound, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import type { UserItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    user: UserItem | null;
    temporaryPassword: string;
}>();

const copied = ref<boolean>(false);

watch(open, (value) => {
    if (!value) {
        copied.value = false;
    }
});

async function copyPassword(): Promise<void> {
    if (!props.temporaryPassword || typeof navigator === 'undefined' || !navigator.clipboard) {
        return;
    }
    try {
        await navigator.clipboard.writeText(props.temporaryPassword);
        copied.value = true;
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Sandi Sementara Akun (Tampil Satu Kali)"
        description="Salin dan serahkan kredensial ini secara internal melalui jalur aman sebelum menutup jendela."
        :close-on-esc="false"
    >
        <div v-if="props.user" class="space-y-4">
            <Alert variant="warning" role="alert">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <div>
                    Nilai sandi sementara <strong>tidak dapat dilihat lagi</strong> setelah dialog ini ditutup.
                    Pemilik akun wajib mengganti sandi dan mengaktifkan 2FA TOTP saat masuk pertama kali.
                </div>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-4 space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                    <span>Akun</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ props.user.nama_lengkap }}</span>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                    <span>Email Kedinasan</span>
                    <span class="font-mono text-slate-900 dark:text-white">{{ props.user.email }}</span>
                </div>

                <div class="pt-2 border-t border-slate-200 dark:border-slate-700">
                    <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1.5 flex items-center gap-1.5">
                        <KeyRound class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
                        <span>Sandi Sementara (16 Karakter)</span>
                    </p>
                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111827] px-3 py-2.5">
                        <code class="font-mono text-sm font-bold tracking-wider text-[#881337] dark:text-[#FDA4AF] select-all break-all">
                            {{ props.temporaryPassword }}
                        </code>
                        <Button variant="outline" size="sm" @click="copyPassword">
                            <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-600" />
                            <Copy v-else class="w-3.5 h-3.5" />
                            <span>{{ copied ? 'Tersalin' : 'Salin' }}</span>
                        </Button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <Button variant="default" size="sm" @click="open = false">
                    Saya Sudah Menyalin, Tutup
                </Button>
            </div>
        </div>
    </Dialog>
</template>
