<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { ShieldCheck } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { RatifyNotulenPayload } from '@/Composables/useNotulen';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { NotulenItem, PelaksanaLookupItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    notulen: NotulenItem | null;
    pelaksanaOptions: PelaksanaLookupItem[];
    lookupLoading: boolean;
    lookupError: string | null;
    onSubmit: (notulenId: number, payload: RatifyNotulenPayload) => Promise<void>;
}>();

const form = reactive({
    kode_pleno: '',
    nomor_sidang: '',
    tanggal_rapat: '',
    isi_keputusan: '',
    pelaksana_id: '',
    tenggat_waktu: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

watch(
    () => [open.value, props.notulen] as const,
    ([isOpen, item]) => {
        if (!isOpen || !item) {
            return;
        }

        errors.value = {};
        generalError.value = null;
        form.kode_pleno = `PLN-${item.tahun_anggaran}-`;
        form.nomor_sidang = '';
        form.tanggal_rapat = new Date().toISOString().slice(0, 10);
        form.isi_keputusan = '';
        form.pelaksana_id = '';
        form.tenggat_waktu = '';
    },
);

async function submitForm(): Promise<void> {
    if (!props.notulen) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onSubmit(props.notulen.id, {
            kode_pleno: form.kode_pleno.trim(),
            nomor_sidang: form.nomor_sidang.trim(),
            tanggal_rapat: form.tanggal_rapat,
            isi_keputusan: form.isi_keputusan.trim(),
            pelaksana_id: Number(form.pelaksana_id),
            tenggat_waktu: form.tenggat_waktu,
        });
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Pengesahan gagal diproses.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Sahkan ke Keputusan Pleno"
        description="Khusus Master. Notulen berubah menjadi MASUK PLENO dan Keputusan Pleno terbentuk secara atomik dalam satu transaksi."
        class="max-w-2xl"
    >
        <form v-if="props.notulen" class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>
            <Alert v-if="props.lookupError" variant="warning" role="alert">
                <span>{{ props.lookupError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3 space-y-0.5">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.notulen.kode_butir }} • {{ props.notulen.nomor_lembar }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.notulen.pokok_bahasan }}
                </p>
                <p class="text-slate-500 dark:text-slate-400">
                    Pengusul: {{ props.notulen.pengusul_nama }} ({{ props.notulen.jabatan_pengusul }})
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="ratifyKodeInput">Kode Pleno *</Label>
                    <Input
                        id="ratifyKodeInput"
                        v-model="form.kode_pleno"
                        required
                        placeholder="PLN-2026-01"
                        :invalid="Boolean(firstFieldError(errors, 'kode_pleno'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'kode_pleno')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'kode_pleno') }}
                    </p>
                </div>

                <div>
                    <Label for="ratifyNomorSidangInput">Nomor Sidang *</Label>
                    <Input
                        id="ratifyNomorSidangInput"
                        v-model="form.nomor_sidang"
                        required
                        placeholder="Pleno Rutin #12/2026"
                        :invalid="Boolean(firstFieldError(errors, 'nomor_sidang'))"
                    />
                    <p v-if="firstFieldError(errors, 'nomor_sidang')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'nomor_sidang') }}
                    </p>
                </div>

                <div>
                    <Label for="ratifyTanggalInput">Tanggal Rapat *</Label>
                    <Input
                        id="ratifyTanggalInput"
                        v-model="form.tanggal_rapat"
                        type="date"
                        required
                        :invalid="Boolean(firstFieldError(errors, 'tanggal_rapat'))"
                    />
                    <p v-if="firstFieldError(errors, 'tanggal_rapat')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tanggal_rapat') }}
                    </p>
                </div>

                <div>
                    <Label for="ratifyTenggatInput">Tenggat Waktu *</Label>
                    <Input
                        id="ratifyTenggatInput"
                        v-model="form.tenggat_waktu"
                        type="date"
                        required
                        :invalid="Boolean(firstFieldError(errors, 'tenggat_waktu'))"
                    />
                    <p v-if="firstFieldError(errors, 'tenggat_waktu')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tenggat_waktu') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="ratifyPelaksanaInput">Pelaksana *</Label>
                <Select
                    id="ratifyPelaksanaInput"
                    v-model="form.pelaksana_id"
                    required
                    :disabled="props.lookupLoading"
                    :invalid="Boolean(firstFieldError(errors, 'pelaksana_id'))"
                >
                    <option value="" disabled>
                        {{ props.lookupLoading ? 'Memuat daftar akun internal aktif...' : 'Pilih akun internal aktif' }}
                    </option>
                    <option
                        v-for="option in props.pelaksanaOptions"
                        :key="option.id"
                        :value="String(option.id)"
                    >
                        {{ option.nama_lengkap }} — {{ option.jabatan }} ({{ option.role }})
                    </option>
                </Select>
                <p v-if="firstFieldError(errors, 'pelaksana_id')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'pelaksana_id') }}
                </p>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Seluruh akun internal aktif (Master, Admin, maupun User) dapat ditugaskan sebagai pelaksana.
                </p>
            </div>

            <div>
                <Label for="ratifyIsiInput">Isi Keputusan Final *</Label>
                <Textarea
                    id="ratifyIsiInput"
                    v-model="form.isi_keputusan"
                    required
                    :rows="4"
                    placeholder="Rumusan keputusan pleno final yang harus dilaksanakan pelaksana."
                    :invalid="Boolean(firstFieldError(errors, 'isi_keputusan'))"
                />
                <p v-if="firstFieldError(errors, 'isi_keputusan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'isi_keputusan') }}
                </p>
            </div>

            <Alert variant="warning">
                <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Pengesahan bersifat atomik: status notulen menjadi MASUK PLENO (terkunci dari edit/arsip)
                    pada saat yang sama dengan pembentukan Keputusan Pleno.
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Mengesahkan...' : 'Sahkan ke Keputusan Pleno' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
