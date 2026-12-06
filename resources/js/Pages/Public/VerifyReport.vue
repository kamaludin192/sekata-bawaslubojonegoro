<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { BadgeCheck, Ban, HelpCircle, SearchX, ShieldCheck } from 'lucide-vue-next';
import Card from '@/Components/ui/Card.vue';

interface PublicVerification {
    verification_code: string;
    tahun_anggaran: number;
    report_type: string;
    summary_snapshot: Record<string, unknown>;
    payload_sha256_short: string;
    issued_at: string | null;
    revoked_at: string | null;
    revoke_reason: string | null;
}

const props = defineProps<{
    status: 'SAH' | 'DICABUT' | 'tidak_ditemukan' | 'tidak_ada_kode';
    verification: PublicVerification | null;
}>();

const isValid = computed<boolean>(() => props.status === 'SAH');
const isRevoked = computed<boolean>(() => props.status === 'DICABUT');

const summaryLabels: Record<string, string> = {
    title: 'Judul Laporan',
    scope_label: 'Cakupan',
    filter_label: 'Filter Dokumen',
    tahun_anggaran: 'Tahun Anggaran',
    total_program: 'Total Program',
    total_kegiatan: 'Total Kegiatan',
    total_pagu: 'Total Pagu (Rp)',
    total_serapan: 'Total Serapan (Rp)',
    serapan_persen: 'Serapan (%)',
    potensi_geser_count: 'Potensi Geser',
    nomor_lembar_list: 'Nomor Lembar',
    jumlah_butir: 'Jumlah Butir',
    nomor_sidang_list: 'Nomor Sidang',
    jumlah_keputusan: 'Jumlah Keputusan',
    jumlah_selesai: 'Selesai',
};

function formatValue(value: unknown): string {
    if (Array.isArray(value)) {
        return value.length > 0 ? value.join(', ') : '—';
    }
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    return String(value);
}
</script>

<template>
    <Head title="Verifikasi Laporan Resmi" />

    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] text-slate-900 dark:text-slate-100 flex flex-col">
        <div class="bawaslu-top-stripe" />

        <main class="flex-1 w-full max-w-2xl mx-auto px-4 py-8 sm:py-12">
            <div class="flex items-center gap-3.5 mb-6">
                <div class="w-14 h-14 rounded-xl bg-white p-1.5 border border-slate-200/30 flex items-center justify-center shrink-0 shadow-sm">
                    <img
                        src="/images/logo-bawaslu.png"
                        alt="Logo Bawaslu Kabupaten Bojonegoro"
                        class="w-full h-full object-contain"
                    >
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold tracking-wider text-[#881337] dark:text-[#FDA4AF] uppercase">
                        Verifikasi Laporan Resmi
                    </p>
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
                        SEKATA — Bawaslu Kabupaten Bojonegoro
                    </p>
                </div>
            </div>

            <Card class="p-5 sm:p-7">
                <template v-if="verification">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <span
                            :class="[
                                'inline-flex w-12 h-12 rounded-full items-center justify-center shrink-0',
                                isValid
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300',
                            ]"
                        >
                            <BadgeCheck v-if="isValid" class="w-6 h-6" />
                            <Ban v-else class="w-6 h-6" />
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ isValid ? 'Dokumen SAH' : 'Dokumen DICABUT' }}
                            </h1>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Status dibaca langsung dari basis data verifikasi SEKATA pada saat halaman dibuka.
                            </p>
                        </div>
                    </div>

                    <dl class="mt-6 space-y-2.5 text-sm">
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">Kode Verifikasi</dt>
                            <dd class="font-mono font-semibold text-[#881337] dark:text-[#FDA4AF] break-all">{{ verification.verification_code }}</dd>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">Tipe Laporan</dt>
                            <dd class="font-mono">{{ verification.report_type }}</dd>
                        </div>
                        <div
                            v-for="(value, key) in verification.summary_snapshot"
                            :key="key"
                            class="flex flex-col sm:flex-row sm:justify-between gap-0.5 border-b border-slate-100 dark:border-slate-800 pb-2.5"
                        >
                            <dt class="text-slate-500 dark:text-slate-400">{{ summaryLabels[String(key)] ?? String(key) }}</dt>
                            <dd class="font-medium text-slate-800 dark:text-slate-100 sm:text-right break-words">{{ formatValue(value) }}</dd>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">Diterbitkan</dt>
                            <dd class="font-mono tabular-nums">{{ verification.issued_at ?? '—' }}</dd>
                        </div>
                        <div v-if="isRevoked" class="flex flex-col sm:flex-row sm:justify-between gap-0.5 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">Dicabut Pada</dt>
                            <dd class="font-mono tabular-nums">{{ verification.revoked_at ?? '—' }}</dd>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5">
                            <dt class="text-slate-500 dark:text-slate-400">Integritas Payload (SHA-256)</dt>
                            <dd class="font-mono text-xs">{{ verification.payload_sha256_short }}</dd>
                        </div>
                    </dl>

                    <p v-if="isRevoked && verification.revoke_reason" class="mt-4 text-xs text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/30 rounded-lg px-3 py-2">
                        Alasan pencabutan: {{ verification.revoke_reason }}
                    </p>
                </template>

                <template v-else>
                    <div class="flex flex-col items-center text-center py-4">
                        <span class="inline-flex w-12 h-12 rounded-full items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                            <SearchX v-if="status === 'tidak_ditemukan'" class="w-6 h-6" />
                            <HelpCircle v-else class="w-6 h-6" />
                        </span>
                        <h1 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">
                            {{ status === 'tidak_ditemukan' ? 'Kode verifikasi tidak ditemukan' : 'Kode verifikasi belum ada' }}
                        </h1>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                            {{ status === 'tidak_ditemukan'
                                ? 'Kode yang Anda pindai tidak terdaftar pada sistem verifikasi SEKATA. Pastikan QR berasal dari dokumen resmi Bawaslu Kabupaten Bojonegoro.'
                                : 'Pindai ulang kode QR pada dokumen resmi untuk membuka halaman verifikasi ini.' }}
                        </p>
                    </div>
                </template>
            </Card>

            <p class="mt-4 flex items-start gap-1.5 text-[11px] text-slate-400 dark:text-slate-500 leading-relaxed">
                <ShieldCheck class="w-3.5 h-3.5 shrink-0 mt-px" />
                <span>Halaman ini hanya menampilkan ringkasan non-sensitif dan status keaslian dokumen. Nama pegawai, isi dokumen pleno, dan berkas bukti tidak pernah ditampilkan di sini.</span>
            </p>
        </main>
    </div>
</template>
