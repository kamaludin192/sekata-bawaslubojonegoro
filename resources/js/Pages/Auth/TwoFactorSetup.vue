<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, Check, Copy, LogOut, ShieldCheck } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import RecoveryCodesModal from '@/Features/Auth/RecoveryCodesModal.vue';

const props = defineProps<{
    qrSvg: string | null;
    manualSecret: string | null;
    recoveryCodes: string[] | null;
}>();

const copiedSecret = ref(false);

const form = useForm({
    code: '',
});

async function copySecret(): Promise<void> {
    if (!props.manualSecret) return;
    try {
        await navigator.clipboard.writeText(props.manualSecret);
        copiedSecret.value = true;
        setTimeout(() => {
            copiedSecret.value = false;
        }, 2000);
    } catch {
        copiedSecret.value = false;
    }
}

function submit(): void {
    form.post('/2fa/setup/confirm');
}

function proceedToDashboard(): void {
    router.visit('/');
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Aktivasi Autentikasi 2FA (TOTP)" />
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] flex flex-col">
        <div class="bawaslu-top-stripe"></div>

        <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
            <Card class="w-full max-w-lg p-6 sm:p-8">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/30 flex items-center justify-center text-[#881337] dark:text-rose-300">
                        <ShieldCheck class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 dark:text-white">
                            Aktivasi Autentikasi Dua Langkah (2FA)
                        </h1>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Pindai QR di Google Authenticator / FreeOTP / Authy, lalu masukkan kode 6 digit pertama.
                        </p>
                    </div>
                </div>

                <div v-if="props.qrSvg" class="mt-5 grid gap-4 sm:grid-cols-[auto_1fr] items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0B1120] p-4">
                    <div
                        class="mx-auto bg-white p-2 rounded-lg border border-slate-200 shadow-2xs"
                        aria-label="QR Code Setup Authenticator 2FA"
                        v-html="props.qrSvg"
                    />
                    <div class="space-y-2 min-w-0">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Kunci Manual Base32 (bila tidak bisa memindai):
                        </p>
                        <div class="rounded-lg bg-white dark:bg-[#1E293B] border border-slate-200 dark:border-slate-700 px-3 py-2 font-mono text-xs break-all text-slate-900 dark:text-slate-100 select-all">
                            {{ props.manualSecret }}
                        </div>
                        <Button variant="outline" size="sm" @click="copySecret">
                            <Check v-if="copiedSecret" class="h-3.5 w-3.5 text-emerald-600" />
                            <Copy v-else class="h-3.5 w-3.5" />
                            <span>{{ copiedSecret ? 'Kunci Disalin' : 'Salin Kunci Manual' }}</span>
                        </Button>
                    </div>
                </div>

                <Alert v-if="form.errors.code" variant="error" role="alert" class="mt-4">
                    <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                    <div>{{ form.errors.code }}</div>
                </Alert>

                <form v-if="!props.recoveryCodes" class="mt-5 space-y-4" @submit.prevent="submit">
                    <div>
                        <Label for="totp_setup_code">Kode 6 Digit dari Aplikasi Authenticator</Label>
                        <Input
                            id="totp_setup_code"
                            v-model="form.code"
                            type="text"
                            autocomplete="one-time-code"
                            placeholder="123456"
                            required
                            :invalid="Boolean(form.errors.code)"
                            class="font-mono tracking-[0.25em] text-center tabular-nums"
                        />
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <Button variant="ghost" size="sm" @click="logout">
                            <LogOut class="h-3.5 w-3.5" />
                            <span>Keluar</span>
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Memverifikasi...' : 'Aktifkan 2FA' }}
                        </Button>
                    </div>
                </form>
            </Card>
        </main>

        <RecoveryCodesModal
            :open="Boolean(props.recoveryCodes && props.recoveryCodes.length > 0)"
            :codes="props.recoveryCodes ?? []"
            @proceed="proceedToDashboard"
        />
    </div>
</template>
