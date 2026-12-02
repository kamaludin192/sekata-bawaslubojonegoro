<script setup lang="ts">
import { ref } from 'vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import Alert from '@/Components/ui/Alert.vue';
import { Check, Copy, Printer, ShieldAlert } from 'lucide-vue-next';

const props = defineProps<{
    open: boolean;
    codes: string[];
}>();

const emit = defineEmits<{
    proceed: [];
}>();

const copied = ref(false);
const confirmedSaved = ref(false);

async function copyAllCodes(): Promise<void> {
    const text = props.codes.join('\n');
    try {
        await navigator.clipboard.writeText(text);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2500);
    } catch {
        copied.value = false;
    }
}

function printCodes(): void {
    if (typeof window !== 'undefined') {
        window.print();
    }
}
</script>

<template>
    <Dialog
        :open="props.open"
        title="Simpan 8 Recovery Codes Anda (Tampil Sekali)"
        description="Setiap Recovery Code hanya dapat dipakai satu kali untuk masuk jika ponsel Authenticator Anda tidak tersedia."
        :close-on-esc="false"
    >
        <Alert variant="warning" role="alert">
            <ShieldAlert class="h-4 w-4 shrink-0 mt-0.5" />
            <span>
                Kode di bawah ini <strong>tidak dapat ditampilkan ulang</strong> setelah Anda meninggalkan halaman ini. Simpan di tempat aman.
            </span>
        </Alert>

        <div class="mt-4 grid grid-cols-2 gap-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0B1120] p-3">
            <div
                v-for="code in props.codes"
                :key="code"
                class="rounded bg-white dark:bg-[#1E293B] border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-center font-mono text-xs font-semibold tracking-wider text-slate-900 dark:text-slate-100 tabular-nums"
            >
                {{ code }}
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 no-print">
            <Button variant="outline" size="sm" @click="copyAllCodes">
                <Check v-if="copied" class="h-3.5 w-3.5 text-emerald-600" />
                <Copy v-else class="h-3.5 w-3.5" />
                <span>{{ copied ? 'Tersalin ke Clipboard' : 'Salin Semua Kode' }}</span>
            </Button>
            <Button variant="outline" size="sm" @click="printCodes">
                <Printer class="h-3.5 w-3.5" />
                <span>Cetak Kode</span>
            </Button>
        </div>

        <label class="mt-4 flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer no-print">
            <input
                v-model="confirmedSaved"
                type="checkbox"
                class="h-4 w-4 rounded border-slate-300 text-[#881337] focus:ring-[#881337]"
            >
            <span>Saya sudah menyimpan atau mencetak ke-8 Recovery Codes di tempat aman.</span>
        </label>

        <div class="mt-5 flex justify-end no-print">
            <Button :disabled="!confirmedSaved" @click="emit('proceed')">
                Masuk ke Ruang Kerja SEKATA
            </Button>
        </div>
    </Dialog>
</template>
