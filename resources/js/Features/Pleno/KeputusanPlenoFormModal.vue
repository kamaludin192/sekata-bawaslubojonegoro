<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { SaveKeputusanPlenoPayload } from '@/Composables/useKeputusanPleno';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { KeputusanPlenoItem, PelaksanaLookupItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editingKeputusan: KeputusanPlenoItem | null;
    activeTahun: number | null;
    pelaksanaOptions: PelaksanaLookupItem[];
    lookupLoading: boolean;
    onSubmit: (payload: SaveKeputusanPlenoPayload, editId: number | null) => Promise<void>;
}>();

const form = reactive({
    kode_pleno: '',
    asal_usulan: '',
    nomor_sidang: '',
    tanggal_rapat: '',
    isi_keputusan: '',
    pelaksana_id: '',
    tenggat_waktu: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingKeputusan !== null);

watch(
    () => [open.value, props.editingKeputusan] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }

        errors.value = {};
        generalError.value = null;

        if (item) {
            form.kode_pleno = item.kode_pleno;
            form.asal_usulan = item.asal_usulan ?? '';
            form.nomor_sidang = item.nomor_sidang;
            form.tanggal_rapat = item.tanggal_rapat ?? '';
            form.isi_keputusan = item.isi_keputusan;
            form.pelaksana_id = String(item.pelaksana_id);
            form.tenggat_waktu = item.tenggat_waktu ?? '';
        } else {
            const ta = props.activeTahun ?? 2026;
            form.kode_pleno = `PLN-${ta}-`;
            form.asal_usulan = '';
            form.nomor_sidang = '';
            form.tanggal_rapat = new Date().toISOString().slice(0, 10);
            form.isi_keputusan = '';
            form.pelaksana_id = '';
            form.tenggat_waktu = '';
        }
    },
);

async function submitForm(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onSubmit(
            {
                tahun_anggaran: props.activeTahun ?? undefined,
                kode_pleno: form.kode_pleno.trim(),
                asal_usulan: form.asal_usulan.trim() || null,
                nomor_sidang: form.nomor_sidang.trim(),
                tanggal_rapat: form.tanggal_rapat,
                isi_keputusan: form.isi_keputusan.trim(),
                pelaksana_id: Number(form.pelaksana_id),
                tenggat_waktu: form.tenggat_waktu,
            },
            props.editingKeputusan?.id ?? null,
        );
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Keputusan Pleno gagal disimpan.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        :title="isEditMode ? 'Edit Instruksi Keputusan Pleno' : 'Tambah Keputusan Pleno'"
        description="Khusus Master. Pelaksana dapat berupa seluruh akun internal aktif (Master, Admin, maupun User)."
        class="max-w-2xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="keputusanKodeInput">Kode Pleno *</Label>
                    <Input
                        id="keputusanKodeInput"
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
                    <Label for="keputusanNomorSidangInput">Nomor Sidang *</Label>
                    <Input
                        id="keputusanNomorSidangInput"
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
                    <Label for="keputusanTanggalInput">Tanggal Rapat *</Label>
                    <Input
                        id="keputusanTanggalInput"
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
                    <Label for="keputusanTenggatInput">Tenggat Waktu *</Label>
                    <Input
                        id="keputusanTenggatInput"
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
                <Label for="keputusanPelaksanaInput">Pelaksana *</Label>
                <Select
                    id="keputusanPelaksanaInput"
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
            </div>

            <div>
                <Label for="keputusanAsalInput">Asal Usulan (opsional)</Label>
                <Input
                    id="keputusanAsalInput"
                    v-model="form.asal_usulan"
                    placeholder="Ringkas asal usulan keputusan"
                    :invalid="Boolean(firstFieldError(errors, 'asal_usulan'))"
                />
                <p v-if="firstFieldError(errors, 'asal_usulan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'asal_usulan') }}
                </p>
            </div>

            <div>
                <Label for="keputusanIsiInput">Isi Keputusan / Instruksi *</Label>
                <Textarea
                    id="keputusanIsiInput"
                    v-model="form.isi_keputusan"
                    required
                    :rows="4"
                    placeholder="Instruksi pleno final yang harus dilaksanakan pelaksana."
                    :invalid="Boolean(firstFieldError(errors, 'isi_keputusan'))"
                />
                <p v-if="firstFieldError(errors, 'isi_keputusan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'isi_keputusan') }}
                </p>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : isEditMode ? 'Simpan Perubahan' : 'Tambah Keputusan' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
