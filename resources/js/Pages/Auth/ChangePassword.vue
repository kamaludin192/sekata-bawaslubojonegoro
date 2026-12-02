<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, KeyRound, LogOut } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const checks = computed(() => {
    const val = form.password;
    return [
        { label: 'Minimal 12 karakter', ok: val.length >= 12 },
        { label: 'Mengandung huruf besar (A–Z)', ok: /[A-Z]/.test(val) },
        { label: 'Mengandung huruf kecil (a–z)', ok: /[a-z]/.test(val) },
        { label: 'Mengandung angka (0–9)', ok: /\d/.test(val) },
        { label: 'Mengandung simbol (!@#$%^&*)', ok: /[^A-Za-z0-9]/.test(val) },
    ];
});

function submit(): void {
    form.post('/password/change', {
        onFinish: () => form.reset('current_password', 'password', 'password_confirmation'),
    });
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Wajib Ganti Kata Sandi" />
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] flex flex-col">
        <div class="bawaslu-top-stripe"></div>

        <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
            <Card class="w-full max-w-md p-6 sm:p-8">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/30 flex items-center justify-center text-[#881337] dark:text-rose-300">
                            <KeyRound class="h-5 w-5" />
                        </div>
                        <div>
                            <h1 class="text-lg font-bold text-slate-900 dark:text-white">
                                Wajib Ganti Kata Sandi
                            </h1>
                            <p class="text-xs text-slate-600 dark:text-slate-400">
                                Sandi sementara harus segera diganti sebelum melanjutkan ke aktivasi 2FA.
                            </p>
                        </div>
                    </div>
                </div>

                <Alert
                    v-if="form.errors.current_password || form.errors.password"
                    variant="error"
                    role="alert"
                    class="mt-4"
                >
                    <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                    <div>{{ form.errors.current_password || form.errors.password }}</div>
                </Alert>

                <form class="mt-5 space-y-4" @submit.prevent="submit">
                    <div>
                        <Label for="current_password">Kata Sandi Saat Ini (Sementara / Lama)</Label>
                        <Input
                            id="current_password"
                            v-model="form.current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                            :invalid="Boolean(form.errors.current_password)"
                        />
                    </div>

                    <div>
                        <Label for="password">Kata Sandi Baru</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            required
                            :invalid="Boolean(form.errors.password)"
                        />
                    </div>

                    <ul class="space-y-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0B1120] p-3 text-xs">
                        <li
                            v-for="item in checks"
                            :key="item.label"
                            class="flex items-center gap-2"
                            :class="item.ok ? 'text-emerald-700 dark:text-emerald-300 font-medium' : 'text-slate-500 dark:text-slate-400'"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5 shrink-0" />
                            <span>{{ item.label }}</span>
                        </li>
                    </ul>

                    <div>
                        <Label for="password_confirmation">Konfirmasi Kata Sandi Baru</Label>
                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                        />
                    </div>

                    <div class="pt-1 flex items-center justify-between gap-2">
                        <Button variant="ghost" size="sm" @click="logout">
                            <LogOut class="h-3.5 w-3.5" />
                            <span>Keluar</span>
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan & Lanjutkan' }}
                        </Button>
                    </div>
                </form>
            </Card>
        </main>
    </div>
</template>
