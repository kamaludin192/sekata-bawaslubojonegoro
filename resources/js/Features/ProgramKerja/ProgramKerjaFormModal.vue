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
import type { SaveProgramKerjaPayload } from '@/Composables/useProgramKerja';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { ProgramKerjaItem, ProgramStatus } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editingProgram: ProgramKerjaItem | null;
    activeTahun: number | null;
    onSubmit: (payload: SaveProgramKerjaPayload, editId: number | null) => Promise<void>;
}>();

const form = reactive({
    kode_program: '',
    nama_program: '',
    penanggung_jawab: 'Ketua Bawaslu Bojonegoro',
    target_output: '',
    capaian_persen: '0',
    status_program: 'BERJALAN' as ProgramStatus,
    keterangan: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingProgram !== null);

watch(
    () => [open.value, props.editingProgram] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }
        errors.value = {};
        generalError.value = null;

        if (item) {
            form.kode_program = item.kode_program;
            form.nama_program = item.nama_program;
            form.penanggung_jawab = item.penanggung_jawab;
            form.target_output = item.target_output;
            form.capaian_persen = String(item.capaian_persen);
            form.status_program = item.status_program;
            form.keterangan = item.keterangan ?? '';
        } else {
            const ta = props.activeTahun ?? 2026;
            form.kode_program = `PRG-${ta}-`;
            form.nama_program = '';
            form.penanggung_jawab = 'Ketua Bawaslu Bojonegoro';
            form.target_output = '';
            form.capaian_persen = '0';
            form.status_program = 'BERJALAN';
            form.keterangan = '';
        }
    },
);

async function submitForm(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        const parsedCapaian = Number.parseInt(form.capaian_persen, 10);
        await props.onSubmit(
            {
                tahun_anggaran: props.activeTahun ?? undefined,
                kode_program: form.kode_program.trim(),
                nama_program: form.nama_program.trim(),
                penanggung_jawab: form.penanggung_jawab.trim(),
                target_output: form.target_output.trim(),
                capaian_persen: Number.isFinite(parsedCapaian) ? parsedCapaian : 0,
                status_program: form.status_program,
                keterangan: form.keterangan.trim() || null,
            },
            props.editingProgram?.id ?? null,
        );
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err);
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        :title="isEditMode ? 'Edit Program Kerja Kelembagaan' : 'Tambah Program Kerja Kelembagaan'"
        :description="`Tahun Anggaran ${props.activeTahun ?? '—'}. Pastikan kode program unik dan persentase capaian berada pada rentang 0–100%.`"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="progKodeInput">Kode Program *</Label>
                    <Input
                        id="progKodeInput"
                        v-model="form.kode_program"
                        required
                        placeholder="PRG-2026-01"
                        :invalid="Boolean(firstFieldError(errors, 'kode_program'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'kode_program')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'kode_program') }}
                    </p>
                </div>

                <div>
                    <Label for="progStatusSelect">Status Program *</Label>
                    <Select
                        id="progStatusSelect"
                        v-model="form.status_program"
                        :invalid="Boolean(firstFieldError(errors, 'status_program'))"
                    >
                        <option value="PERENCANAAN">PERENCANAAN</option>
                        <option value="BERJALAN">BERJALAN</option>
                        <option value="TERCAPAI">TERCAPAI</option>
                        <option value="PERLU ATENSI">PERLU ATENSI</option>
                    </Select>
                    <p v-if="firstFieldError(errors, 'status_program')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'status_program') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="progNamaInput">Nama Program Kerja *</Label>
                <Input
                    id="progNamaInput"
                    v-model="form.nama_program"
                    required
                    placeholder="Contoh: Pengawasan Pemutakhiran Data Pemilih..."
                    :invalid="Boolean(firstFieldError(errors, 'nama_program'))"
                />
                <p v-if="firstFieldError(errors, 'nama_program')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'nama_program') }}
                </p>
            </div>

            <div>
                <Label for="progPjInput">Penanggung Jawab Pimpinan *</Label>
                <Input
                    id="progPjInput"
                    v-model="form.penanggung_jawab"
                    required
                    placeholder="Contoh: Ketua Bawaslu Bojonegoro"
                    :invalid="Boolean(firstFieldError(errors, 'penanggung_jawab'))"
                />
                <p v-if="firstFieldError(errors, 'penanggung_jawab')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'penanggung_jawab') }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <Label for="progTargetInput">Target Output Utama *</Label>
                    <Input
                        id="progTargetInput"
                        v-model="form.target_output"
                        required
                        placeholder="100% Kecamatan Tersupervisi"
                        :invalid="Boolean(firstFieldError(errors, 'target_output'))"
                    />
                    <p v-if="firstFieldError(errors, 'target_output')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'target_output') }}
                    </p>
                </div>

                <div>
                    <Label for="progCapaianInput">Capaian (%) *</Label>
                    <Input
                        id="progCapaianInput"
                        v-model="form.capaian_persen"
                        type="number"
                        min="0"
                        max="100"
                        required
                        :invalid="Boolean(firstFieldError(errors, 'capaian_persen'))"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'capaian_persen')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'capaian_persen') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="progKetTextarea">Catatan Kontrol</Label>
                <Textarea
                    id="progKetTextarea"
                    v-model="form.keterangan"
                    :rows="2"
                    placeholder="Keterangan ringkas progres atau kendala strategis..."
                    :invalid="Boolean(firstFieldError(errors, 'keterangan'))"
                />
                <p v-if="firstFieldError(errors, 'keterangan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'keterangan') }}
                </p>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan Program') }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
