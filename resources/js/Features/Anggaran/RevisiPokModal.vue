<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { ArrowRight, RefreshCcw } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { RevisiPokPayload } from '@/Composables/useAnggaranActions';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import { compareDecimalStrings, formatRupiah } from '@/lib/formatters';
import type { RenjaKegiatanItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    renja: RenjaKegiatanItem | null;
    onSubmit: (renjaId: number, payload: RevisiPokPayload) => Promise<void>;
}>();

const form = reactive({
    nomor_revisi: '',
    pagu_sesudah: '0.00',
    keterangan: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

watch(
    () => [open.value, props.renja] as const,
    ([isOpen, item]) => {
        if (!isOpen || !item) {
            return;
        }

        errors.value = {};
        generalError.value = null;
        form.nomor_revisi = `POK-${item.tahun_anggaran}-01`;
        form.pagu_sesudah = item.pagu;
        form.keterangan = '';
    },
);

async function submitForm(): Promise<void> {
    if (!props.renja) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    const paguSesudah = form.pagu_sesudah.trim();

    if (compareDecimalStrings(paguSesudah, props.renja.serapan) < 0) {
        generalError.value = 'Pagu sesudah revisi tidak boleh lebih kecil dari serapan yang sudah tercatat.';
        submitting.value = false;

        return;
    }

    try {
        await props.onSubmit(props.renja.id, {
            nomor_revisi: form.nomor_revisi.trim(),
            pagu_sesudah: paguSesudah,
            keterangan: form.keterangan.trim(),
        });
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Revisi POK gagal disimpan.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Revisi Pagu POK"
        :description="`Jalur tunggal perubahan pagu RENJA ${props.renja?.kode_kegiatan ?? ''}. Setiap revisi tercatat permanen pada log dan audit.`"
        class="max-w-xl"
    >
        <form v-if="props.renja" class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pagu Saat Ini</p>
                    <p class="mt-0.5 font-mono tabular-nums font-bold text-slate-900 dark:text-white">
                        {{ formatRupiah(props.renja.pagu) }}
                    </p>
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        Pagu semula {{ formatRupiah(props.renja.pagu_semula) }}
                    </p>
                </div>

                <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/20 p-3">
                    <p class="text-[11px] font-medium text-emerald-800 dark:text-emerald-200">Serapan Tercatat</p>
                    <p class="mt-0.5 font-mono tabular-nums font-bold text-emerald-800 dark:text-emerald-200">
                        {{ formatRupiah(props.renja.serapan) }}
                    </p>
                    <p class="mt-1 text-[10px] text-emerald-700 dark:text-emerald-300">
                        Pagu baru tidak boleh di bawah nilai serapan ini.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="revisiPokNomorInput">Nomor Revisi *</Label>
                    <Input
                        id="revisiPokNomorInput"
                        v-model="form.nomor_revisi"
                        required
                        placeholder="POK-2026-01"
                        :invalid="Boolean(firstFieldError(errors, 'nomor_revisi'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'nomor_revisi')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'nomor_revisi') }}
                    </p>
                </div>

                <div>
                    <Label for="revisiPokPaguInput">Pagu Sesudah Revisi (Rp) *</Label>
                    <Input
                        id="revisiPokPaguInput"
                        v-model="form.pagu_sesudah"
                        required
                        placeholder="25000000.00"
                        :invalid="Boolean(firstFieldError(errors, 'pagu_sesudah'))"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'pagu_sesudah')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'pagu_sesudah') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 font-mono tabular-nums">
                <span>{{ formatRupiah(props.renja.pagu) }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
                <span class="font-semibold text-slate-900 dark:text-white">{{ formatRupiah(form.pagu_sesudah) }}</span>
            </div>

            <div>
                <Label for="revisiPokKeteranganInput">Alasan / Keterangan Revisi *</Label>
                <Textarea
                    id="revisiPokKeteranganInput"
                    v-model="form.keterangan"
                    required
                    :rows="3"
                    placeholder="Contoh: Penyesuaian pagu hasil rapat pleno karena pergeseran kebutuhan perjalanan dinas."
                    :invalid="Boolean(firstFieldError(errors, 'keterangan'))"
                />
                <p v-if="firstFieldError(errors, 'keterangan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'keterangan') }}
                </p>
            </div>

            <Alert variant="warning">
                <RefreshCcw class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Perubahan pagu hanya sah melalui aksi ini. Pagu semula tidak diubah, dan revisi tidak dapat
                    dihapus setelah tersimpan.
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : 'Simpan Revisi POK' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
