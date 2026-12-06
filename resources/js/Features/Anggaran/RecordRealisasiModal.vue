<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { ArrowDownRight, ArrowUpRight, Wallet } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { RecordRealisasiPayload } from '@/Composables/useAnggaranActions';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import { compareDecimalStrings, formatRupiah } from '@/lib/formatters';
import type { RenjaKegiatanItem, TahapPencairan } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    renja: RenjaKegiatanItem | null;
    onSubmit: (renjaId: number, payload: RecordRealisasiPayload) => Promise<void>;
}>();

const form = reactive({
    serapan_sesudah: '0.00',
    tanggal_realisasi: '',
    tahap_pencairan: 'Belum Diajukan' as TahapPencairan,
    catatan: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isDownwardCorrection = computed<boolean>(() => {
    if (!props.renja) {
        return false;
    }

    return compareDecimalStrings(form.serapan_sesudah, props.renja.serapan) < 0;
});

const exceedsPagu = computed<boolean>(() => {
    if (!props.renja) {
        return false;
    }

    return compareDecimalStrings(form.serapan_sesudah, props.renja.pagu) > 0;
});

function todayIsoDate(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

watch(
    () => [open.value, props.renja] as const,
    ([isOpen, item]) => {
        if (!isOpen || !item) {
            return;
        }

        errors.value = {};
        generalError.value = null;
        form.serapan_sesudah = item.serapan;
        form.tanggal_realisasi = todayIsoDate();
        form.tahap_pencairan = item.tahap_pencairan;
        form.catatan = '';
    },
);

async function submitForm(): Promise<void> {
    if (!props.renja) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onSubmit(props.renja.id, {
            serapan_sesudah: form.serapan_sesudah.trim(),
            tanggal_realisasi: form.tanggal_realisasi,
            tahap_pencairan: form.tahap_pencairan,
            catatan: form.catatan.trim() !== '' ? form.catatan.trim() : null,
        });
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Realisasi gagal dicatat.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Catat Realisasi Serapan"
        :description="`Pembaruan serapan kumulatif RENJA ${props.renja?.kode_kegiatan ?? ''}. Kurva-S dihitung ulang otomatis oleh server.`"
        class="max-w-xl"
    >
        <form v-if="props.renja" class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pagu</p>
                    <p class="mt-0.5 font-mono tabular-nums font-bold text-slate-900 dark:text-white">
                        {{ formatRupiah(props.renja.pagu) }}
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Serapan Kini</p>
                    <p class="mt-0.5 font-mono tabular-nums font-bold text-emerald-700 dark:text-emerald-300">
                        {{ formatRupiah(props.renja.serapan) }}
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Sisa Pagu</p>
                    <p class="mt-0.5 font-mono tabular-nums font-bold text-slate-900 dark:text-white">
                        {{ formatRupiah(props.renja.sisa_pagu) }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="realisasiSerapanInput">Serapan Kumulatif Sesudah (Rp) *</Label>
                    <Input
                        id="realisasiSerapanInput"
                        v-model="form.serapan_sesudah"
                        required
                        placeholder="15000000.00"
                        :invalid="Boolean(firstFieldError(errors, 'serapan_sesudah')) || exceedsPagu"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'serapan_sesudah')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'serapan_sesudah') }}
                    </p>
                    <p v-else-if="exceedsPagu" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        Serapan tidak boleh melebihi pagu RENJA.
                    </p>
                </div>

                <div>
                    <Label for="realisasiTanggalInput">Tanggal Realisasi *</Label>
                    <Input
                        id="realisasiTanggalInput"
                        v-model="form.tanggal_realisasi"
                        type="date"
                        required
                        :max="todayIsoDate()"
                        :invalid="Boolean(firstFieldError(errors, 'tanggal_realisasi'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'tanggal_realisasi')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tanggal_realisasi') }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="realisasiTahapSelect">Tahap Pencairan *</Label>
                    <Select
                        id="realisasiTahapSelect"
                        v-model="form.tahap_pencairan"
                        :invalid="Boolean(firstFieldError(errors, 'tahap_pencairan'))"
                    >
                        <option value="Belum Diajukan">Belum Diajukan</option>
                        <option value="Pengajuan SPJ">Pengajuan SPJ</option>
                        <option value="Verifikasi BPP">Verifikasi BPP</option>
                        <option value="Terbit SPM">Terbit SPM</option>
                        <option value="Cair SP2D">Cair SP2D</option>
                    </Select>
                </div>

                <div>
                    <Label for="realisasiCatatanInput">Catatan (Opsional)</Label>
                    <Input
                        id="realisasiCatatanInput"
                        v-model="form.catatan"
                        placeholder="Nomor SP2D / berita acara"
                    />
                </div>
            </div>

            <Alert v-if="isDownwardCorrection" variant="warning">
                <ArrowDownRight class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Nilai lebih kecil dari serapan saat ini akan dicatat sebagai <strong>koreksi turun</strong>.
                    Pastikan angka sudah benar karena log realisasi bersifat permanen.
                </span>
            </Alert>

            <Alert v-else variant="info">
                <Wallet class="w-4 h-4 shrink-0 mt-0.5" />
                <span class="flex items-center gap-1">
                    KPI dan titik Kurva-S akan menyesuaikan serapan baru
                    <ArrowUpRight class="w-3.5 h-3.5" />
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : 'Simpan Realisasi' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
