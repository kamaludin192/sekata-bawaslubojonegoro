<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { CreateTahunAnggaranPayload, UpdateTahunAnggaranPayload } from '@/Composables/useTahunAnggaran';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { TahunAnggaranItem, TahunAnggaranStatus } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editingItem: TahunAnggaranItem | null;
    onSubmitCreate: (payload: CreateTahunAnggaranPayload) => Promise<void>;
    onSubmitUpdate: (tahun: number, payload: UpdateTahunAnggaranPayload) => Promise<void>;
}>();

const form = reactive({
    tahun: '',
    label: '',
    status: 'RENCANA' as TahunAnggaranStatus,
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingItem !== null);

watch(
    () => [open.value, props.editingItem] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }
        errors.value = {};
        generalError.value = null;

        if (item) {
            form.tahun = String(item.tahun);
            form.label = item.label;
            form.status = item.status;
        } else {
            form.tahun = '';
            form.label = '';
            form.status = 'RENCANA';
        }
    },
);

async function submitForm(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        if (props.editingItem) {
            await props.onSubmitUpdate(props.editingItem.tahun, {
                label: form.label.trim(),
                status: form.status,
            });
        } else {
            await props.onSubmitCreate({
                tahun: Number.parseInt(form.tahun, 10),
                label: form.label.trim(),
                status: form.status,
            });
        }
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
        :title="isEditMode ? 'Edit Tahun Anggaran' : 'Tambah Tahun Anggaran Baru'"
        description="Tahun Anggaran baru otomatis men-seed 12 target RPD bulanan. TA berstatus ARSIP tetap dapat diedit dengan pencatatan audit before/after."
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <Alert v-if="editingItem?.status === 'ARSIP'" variant="warning">
                <span>
                    Anda sedang menyunting Tahun Anggaran berstatus <strong>ARSIP</strong>. Perubahan label atau status tetap diizinkan dan dicatat ke Audit Log.
                </span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="taTahunInput">Tahun Numerik *</Label>
                    <Input
                        id="taTahunInput"
                        v-model="form.tahun"
                        type="number"
                        min="2000"
                        max="2100"
                        required
                        :disabled="isEditMode"
                        placeholder="2028"
                        :invalid="Boolean(firstFieldError(errors, 'tahun'))"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'tahun')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tahun') }}
                    </p>
                </div>

                <div>
                    <Label for="taStatusSelect">Status *</Label>
                    <Select
                        id="taStatusSelect"
                        v-model="form.status"
                        :invalid="Boolean(firstFieldError(errors, 'status'))"
                    >
                        <option value="AKTIF">AKTIF</option>
                        <option value="RENCANA">RENCANA</option>
                        <option value="ARSIP">ARSIP</option>
                    </Select>
                    <p v-if="firstFieldError(errors, 'status')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'status') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="taLabelInput">Label Tampilan *</Label>
                <Input
                    id="taLabelInput"
                    v-model="form.label"
                    required
                    placeholder="Contoh: 2028 (Rencana)"
                    :invalid="Boolean(firstFieldError(errors, 'label'))"
                />
                <p v-if="firstFieldError(errors, 'label')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'label') }}
                </p>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Tambah Tahun Anggaran') }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
