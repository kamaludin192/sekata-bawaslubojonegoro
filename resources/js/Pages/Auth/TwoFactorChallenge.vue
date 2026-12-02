<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, KeyRound, LogOut, Shield } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';

const usingRecovery = ref(false);

const form = useForm({
    code: '',
});

function toggleMode(): void {
    usingRecovery.value = !usingRecovery.value;
    form.code = '';
    form.clearErrors();
}

function submit(): void {
    form.post('/2fa/challenge', {
        onFinish: () => form.reset('code'),
    });
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Verifikasi 2FA" />
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] flex flex-col">
        <div class="bawaslu-top-stripe"></div>

        <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
            <Card class="w-full max-w-md p-6 sm:p-8">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/30 flex items-center justify-center text-[#881337] dark:text-rose-300">
                        <KeyRound v-if="usingRecovery" class="h-5 w-5" />
                        <Shield v-else class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 dark:text-white">
                            Verifikasi Keamanan 2FA
                        </h1>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            {{
                                usingRecovery
                                    ? 'Masukkan salah satu Recovery Code (dipakai sekali) yang Anda simpan.'
                                    : 'Masukkan kode 6 digit terbaru dari aplikasi Authenticator Anda.'
                            }}
                        </p>
                    </div>
                </div>

                <Alert v-if="form.errors.code" variant="error" role="alert" class="mt-4">
                    <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                    <div>{{ form.errors.code }}</div>
                </Alert>

                <form class="mt-5 space-y-4" @submit.prevent="submit">
                    <div>
                        <Label for="challenge_code">
                            {{ usingRecovery ? 'Recovery Code (misal ABCD-EFGH)' : 'Kode Authenticator 6 Digit' }}
                        </Label>
                        <Input
                            id="challenge_code"
                            v-model="form.code"
                            type="text"
                            autocomplete="one-time-code"
                            :placeholder="usingRecovery ? 'XXXX-XXXX' : '123456'"
                            required
                            :invalid="Boolean(form.errors.code)"
                            class="font-mono text-center tracking-widest tabular-nums"
                        />
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <button
                            type="button"
                            class="font-semibold text-[#881337] dark:text-amber-300 hover:underline cursor-pointer"
                            @click="toggleMode"
                        >
                            {{ usingRecovery ? 'Gunakan kode Authenticator 6 digit' : 'Gunakan Recovery Code darurat' }}
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <Button variant="ghost" size="sm" @click="logout">
                            <LogOut class="h-3.5 w-3.5" />
                            <span>Keluar</span>
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Memverifikasi...' : 'Verifikasi & Masuk' }}
                        </Button>
                    </div>
                </form>
            </Card>
        </main>
    </div>
</template>
