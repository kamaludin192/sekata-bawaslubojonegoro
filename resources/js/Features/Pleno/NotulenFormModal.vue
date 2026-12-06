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
import type { SaveNotulenPayload } from '@/Composables/useNotulen';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { NotulenItem, StatusLembar } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editingNotulen: NotulenItem | null;
    activeTahun: number | null;
    onSubmit: (payload: SaveNotulenPayload, editId: number | null) => Promise<void>;
}>();

const form = reactive({
    kode_butir: '',
    nomor_lembar: '',
    tanggal_catat: '',
    pengusul_nama: '',
    jabatan_pengusul: '',
    pokok_bahasan: '',
    catatan_notulen: '',
    status_lembar: 'DICATAT NOTULEN' as StatusLembar,
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingNotulen !== null);

watch(
    () => [open.value, props.editingNotulen] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }

        errors.value = {};
        generalError.value = null;

        if (item) {
            form.kode_butir = item.kode_butir;
            form.nomor_lembar = item.nomor_lembar;
            form.tanggal_catat = item.tanggal_catat ?? '';
            form.pengusul_nama = item.pengusul_nama;
            form.jabatan_pengusul = item.jabatan_pengusul;
            form.pokok_bahasan = item.pokok_bahasan;
            form.catatan_notulen = item.catatan_notulen;
            form.status_lembar =
                item.status_lembar === 'MASUK PLENO' ? 'DICATAT NOTULEN' : item.status_lembar;
        } else {
            const ta = props.activeTahun ?? 2026;
            form.kode_butir = `NTL-${ta}-`;
            form.nomor_lembar = '';
            form.tanggal_catat = new Date().toISOString().slice(0, 10);
            form.pengusul_nama = '';
            form.jabatan_pengusul = '';
            form.pokok_bahasan = '';
            form.catatan_notulen = '';
            form.status_lembar = 'DICATAT NOTULEN';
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
                kode_butir: form.kode_butir.trim(),
                nomor_lembar: form.nomor_lembar.trim(),
                tanggal_catat: form.tanggal_catat,
                pengusul_nama: form.pengusul_nama.trim(),
                jabatan_pengusul: form.jabatan_pengusul.trim(),
                pokok_bahasan: form.pokok_bahasan.trim(),
                catatan_notulen: form.catatan_notulen.trim(),
                status_lembar: form.status_lembar,
            },
            props.editingNotulen?.id ?? null,
        );
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Notulen gagal disimpan.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        :title="isEditMode ? 'Edit Notulen & Lembar Pleno' : 'Tambah Notulen & Lembar Pleno'"
        :description="`Tahun Anggaran ${props.activeTahun ?? '—'}. Status MASUK PLENO hanya dapat dicapai melalui pengesahan Master.`"
        class="max-w-2xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="notulenKodeInput">Kode Butir *</Label>
                    <Input
                        id="notulenKodeInput"
                        v-model="form.kode_butir"
                        required
                        placeholder="NTL-2026-01"
                        :invalid="Boolean(firstFieldError(errors, 'kode_butir'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'kode_butir')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'kode_butir') }}
                    </p>
                </div>

                <div>
                    <Label for="notulenNomorLembarInput">Nomor Lembar *</Label>
                    <Input
                        id="notulenNomorLembarInput"
                        v-model="form.nomor_lembar"
                        required
                        placeholder="Lembar Pleno #01/2026"
                        :invalid="Boolean(firstFieldError(errors, 'nomor_lembar'))"
                    />
                    <p v-if="firstFieldError(errors, 'nomor_lembar')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'nomor_lembar') }}
                    </p>
                </div>

                <div>
                    <Label for="notulenTanggalInput">Tanggal Catat *</Label>
                    <Input
                        id="notulenTanggalInput"
                        v-model="form.tanggal_catat"
                        type="date"
                        required
                        :invalid="Boolean(firstFieldError(errors, 'tanggal_catat'))"
                    />
                    <p v-if="firstFieldError(errors, 'tanggal_catat')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tanggal_catat') }}
                    </p>
                </div>

                <div>
                    <Label for="notulenStatusInput">Status Lembar</Label>
                    <Select id="notulenStatusInput" v-model="form.status_lembar">
                        <option value="DICATAT NOTULEN">DICATAT NOTULEN</option>
                        <option value="TERHIMPUN LEMBAR PLENO">TERHIMPUN LEMBAR PLENO</option>
                    </Select>
                </div>

                <div>
                    <Label for="notulenPengusulInput">Nama Pengusul *</Label>
                    <Input
                        id="notulenPengusulInput"
                        v-model="form.pengusul_nama"
                        required
                        placeholder="Nama pengusul rapat"
                        :invalid="Boolean(firstFieldError(errors, 'pengusul_nama'))"
                    />
                    <p v-if="firstFieldError(errors, 'pengusul_nama')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'pengusul_nama') }}
                    </p>
                </div>

                <div>
                    <Label for="notulenJabatanInput">Jabatan Pengusul *</Label>
                    <Input
                        id="notulenJabatanInput"
                        v-model="form.jabatan_pengusul"
                        required
                        placeholder="Jabatan pengusul"
                        :invalid="Boolean(firstFieldError(errors, 'jabatan_pengusul'))"
                    />
                    <p v-if="firstFieldError(errors, 'jabatan_pengusul')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'jabatan_pengusul') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="notulenPokokInput">Pokok Bahasan *</Label>
                <Input
                    id="notulenPokokInput"
                    v-model="form.pokok_bahasan"
                    required
                    placeholder="Pokok bahasan utama rapat"
                    :invalid="Boolean(firstFieldError(errors, 'pokok_bahasan'))"
                />
                <p v-if="firstFieldError(errors, 'pokok_bahasan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'pokok_bahasan') }}
                </p>
            </div>

            <div>
                <Label for="notulenCatatanInput">Catatan Notulen *</Label>
                <Textarea
                    id="notulenCatatanInput"
                    v-model="form.catatan_notulen"
                    required
                    :rows="4"
                    placeholder="Ringkasan catatan rapat dan usulan tindak lanjut."
                    :invalid="Boolean(firstFieldError(errors, 'catatan_notulen'))"
                />
                <p v-if="firstFieldError(errors, 'catatan_notulen')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'catatan_notulen') }}
                </p>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : isEditMode ? 'Simpan Perubahan' : 'Tambah Notulen' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
