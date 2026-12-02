<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowRight, Eye, EyeOff } from 'lucide-vue-next';
import IntroCurtain from '@/Features/Auth/IntroCurtain.vue';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';

defineProps<{
    appName?: string;
}>();

const showPassword = ref(false);
const capsLockActive = ref(false);

const form = useForm({
    email: '',
    password: '',
});

function handleKeyEvent(event: KeyboardEvent): void {
    capsLockActive.value = event.getModifierState?.('CapsLock') ?? false;
}

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk ke Ruang Kerja" />
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] text-slate-900 dark:text-slate-100 flex flex-col">
        <IntroCurtain />
        <div class="bawaslu-top-stripe"></div>

        <div class="flex-1 flex flex-col lg:flex-row">
            <section class="lg:w-[44%] bg-[#0F172A] jonegoroan-pattern text-white p-6 sm:p-8 lg:p-12 flex flex-col justify-between relative overflow-hidden">
                <div class="relative z-10 flex items-center gap-4">
                    <div class="w-16 h-16 sm:w-[76px] sm:h-[76px] rounded-xl bg-white p-1.5 border border-slate-200/30 flex items-center justify-center shrink-0 shadow-sm">
                        <img
                            src="/images/logo-bawaslu.png"
                            alt="Logo Bawaslu Kabupaten Bojonegoro"
                            class="w-full h-full object-contain"
                        >
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-wider text-amber-300 uppercase">
                            Badan Pengawas Pemilihan Umum
                        </p>
                        <p class="text-sm font-medium text-slate-200 mt-0.5">
                            Kabupaten Bojonegoro
                        </p>
                    </div>
                </div>

                <div class="relative z-10 mt-6 mb-2 lg:my-0 space-y-3">
                    <h1 class="text-3xl lg:text-4xl font-bold tracking-tight leading-[1.1] text-white">
                        {{ appName || 'SEKATA' }}
                    </h1>
                    <p class="text-sm sm:text-base text-slate-200 font-normal leading-relaxed max-w-sm">
                        Sistem Elektronik Keputusan Pleno &amp; Tata Kelola Anggaran
                    </p>
                </div>

                <div class="hidden lg:flex relative z-10 pt-5 border-t border-white/10 items-center justify-between text-[11px] text-slate-400">
                    <span>Jl. Pahlawan No. 7, Kadipaten, Bojonegoro</span>
                    <span class="font-mono text-slate-300 tabular-nums">Akses Internal Tertutup</span>
                </div>
            </section>

            <main class="flex-1 flex items-center justify-center p-4 sm:p-8 lg:p-12">
                <Card class="w-full max-w-[26.5rem] p-6 sm:p-8">
                    <div class="mb-5">
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white tracking-tight">
                            Masuk ke Ruang Kerja
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                            Gunakan akun kedinasan Bawaslu Kabupaten Bojonegoro yang didaftarkan oleh Pimpinan atau Administrator.
                        </p>
                    </div>

                    <Alert v-if="form.errors.email || form.errors.password" variant="error" role="alert" class="mb-4">
                        <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                        <div>
                            <p class="font-bold">Gagal Masuk ke Sistem</p>
                            <p class="mt-0.5">{{ form.errors.email || form.errors.password }}</p>
                        </div>
                    </Alert>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <Label for="email">Email Kedinasan</Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                placeholder="nama@bojonegoro.bawaslu.go.id"
                                required
                                :invalid="Boolean(form.errors.email)"
                            />
                        </div>

                        <div>
                            <Label for="password">Kata Sandi</Label>
                            <div class="relative">
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    required
                                    :invalid="Boolean(form.errors.password)"
                                    class="pr-10"
                                    @keydown="handleKeyEvent"
                                    @keyup="handleKeyEvent"
                                />
                                <button
                                    type="button"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 cursor-pointer"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="capsLockActive" class="mt-1.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                Tombol Caps Lock sedang aktif.
                            </p>
                        </div>

                        <div class="pt-1">
                            <Button
                                type="submit"
                                class="w-full"
                                :disabled="form.processing"
                            >
                                <span>{{ form.processing ? 'Memverifikasi...' : 'Masuk ke Ruang Kerja' }}</span>
                                <ArrowRight class="h-4 w-4" />
                            </Button>
                        </div>
                    </form>
                </Card>
            </main>
        </div>
    </div>
</template>
