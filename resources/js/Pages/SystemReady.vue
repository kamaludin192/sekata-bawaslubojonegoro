<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { LogOut } from 'lucide-vue-next';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import IdleWarningDialog from '@/Components/layout/IdleWarningDialog.vue';
import { useApiClient } from '@/Composables/useApiClient';
import { useIdleSessionGuard } from '@/Composables/useIdleSessionGuard';

defineProps<{
    appName?: string;
}>();

const page = usePage<{
    app?: { name?: string; sessionLifetimeMinutes?: number };
    auth?: { user?: { nama_lengkap: string; email: string; role: string } | null };
}>();

const api = useApiClient();

function logout(): void {
    router.post('/logout');
}

const idleGuard = useIdleSessionGuard({
    lifetimeMinutes: page.props.app?.sessionLifetimeMinutes ?? 60,
    onExtend: async () => {
        await api.get('/api/v1/ping');
    },
    onExpire: logout,
});
</script>

<template>
    <Head title="Pondasi Sistem" />
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] text-slate-900 dark:text-slate-100">
        <div class="bawaslu-top-stripe"></div>
        <main class="mx-auto max-w-2xl px-6 py-16">
            <Card class="p-6">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <img
                            src="/images/logo-bawaslu.png"
                            alt="Logo Bawaslu Kabupaten Bojonegoro"
                            class="h-10 w-10 object-contain"
                        >
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-[#881337] uppercase">
                                Bawaslu Kabupaten Bojonegoro
                            </p>
                            <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ appName || 'SEKATA' }} — Gerbang Auth &amp; 2FA Terverifikasi
                            </h1>
                        </div>
                    </div>

                    <Button variant="outline" size="sm" @click="logout">
                        <LogOut class="h-3.5 w-3.5" />
                        <span>Keluar</span>
                    </Button>
                </div>

                <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                    Inertia.js (CSR), Vue 3, TypeScript, Tailwind CSS, font lokal IBM Plex Sans /
                    <span class="font-mono tabular-nums">IBM Plex Mono</span>, dan pipeline autentikasi tertutup aktif tanpa CDN eksternal.
                </p>
            </Card>
        </main>

        <IdleWarningDialog
            :open="idleGuard.showWarning.value"
            :remaining-seconds="idleGuard.remainingSeconds.value"
            @extend="idleGuard.extendSession"
            @logout="logout"
        />
    </div>
</template>
