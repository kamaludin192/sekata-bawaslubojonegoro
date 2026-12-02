<script setup lang="ts">
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { Lock } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { CreateRenjaPayload, UpdateRenjaPayload } from '@/Composables/useRenja';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import { formatRupiah } from '@/lib/formatters';
import type {
    KelompokAnggaran,
    ProgramKerjaItem,
    RenjaKegiatanItem,
    RenjaStatus,
    TahapPencairan,
} from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
    defineProps<{
        editingRenja: RenjaKegiatanItem | null;
        activeTahun: number | null;
        programs: ProgramKerjaItem[];
        focusField?: 'tanggal_kegiatan' | null;
        onSubmitCreate: (payload: CreateRenjaPayload) => Promise<void>;
        onSubmitUpdate: (renjaId: number, payload: UpdateRenjaPayload) => Promise<void>;
    }>(),
    {
        focusField: null,
    },
);

const tanggalInputRef = ref<InstanceType<typeof Input> | null>(null);

const form = reactive({
    program_id: '',
    kode_kegiatan: '',
    nama_kegiatan: '',
    kelompok_anggaran: 'Non-Operasional' as KelompokAnggaran,
    tipe_kegiatan: 'Rapat Biasa',
    tanggal_kegiatan: '',
    pagu: '15000000.00',
    pagu_semula: '15000000.00',
    serapan: '0.00',
    tahap_pencairan: 'Belum Diajukan' as TahapPencairan,
    status_kegiatan: 'BELUM TERLAKSANA' as RenjaStatus,
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingRenja !== null);

watch(
    () => [open.value, props.editingRenja, props.focusField] as const,
    async ([isOpen, item, focusTarget]) => {
        if (!isOpen) {
            return;
        }
        errors.value = {};
        generalError.value = null;

        if (item) {
            form.program_id = item.program_id !== null ? String(item.program_id) : '';
            form.kode_kegiatan = item.kode_kegiatan;
            form.nama_kegiatan = item.nama_kegiatan;
            form.kelompok_anggaran = item.kelompok_anggaran;
            form.tipe_kegiatan = item.tipe_kegiatan;
            form.tanggal_kegiatan = item.tanggal_kegiatan ?? '';
            form.pagu = item.pagu;
            form.pagu_semula = item.pagu_semula;
            form.serapan = item.serapan;
            form.tahap_pencairan = item.tahap_pencairan;
            form.status_kegiatan = item.status_kegiatan;
        } else {
            const ta = props.activeTahun ?? 2026;
            form.program_id = '';
            form.kode_kegiatan = `RJ-${ta}-`;
            form.nama_kegiatan = '';
            form.kelompok_anggaran = 'Non-Operasional';
            form.tipe_kegiatan = 'Rapat Biasa';
            form.tanggal_kegiatan = '';
            form.pagu = '15000000';
            form.pagu_semula = '15000000';
            form.serapan = '0';
            form.tahap_pencairan = 'Belum Diajukan';
            form.status_kegiatan = 'BELUM TERLAKSANA';
        }

        if (focusTarget === 'tanggal_kegiatan') {
            await nextTick();
            tanggalInputRef.value?.focus();
        }
    },
);

async function submitForm(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    const programId = form.program_id !== '' ? Number.parseInt(form.program_id, 10) : null;
    const tanggalValue = form.tanggal_kegiatan.trim() !== '' ? form.tanggal_kegiatan.trim() : null;

    try {
        if (props.editingRenja) {
            // Mode Edit: pagu, pagu_semula, and serapan are intentionally excluded from payload.
            await props.onSubmitUpdate(props.editingRenja.id, {
                program_id: programId,
                kode_kegiatan: form.kode_kegiatan.trim(),
                nama_kegiatan: form.nama_kegiatan.trim(),
                kelompok_anggaran: form.kelompok_anggaran,
                tipe_kegiatan: form.tipe_kegiatan.trim(),
                tanggal_kegiatan: tanggalValue,
                tahap_pencairan: form.tahap_pencairan,
                status_kegiatan: form.status_kegiatan,
            });
        } else {
            await props.onSubmitCreate({
                tahun_anggaran: props.activeTahun ?? undefined,
                program_id: programId,
                kode_kegiatan: form.kode_kegiatan.trim(),
                nama_kegiatan: form.nama_kegiatan.trim(),
                kelompok_anggaran: form.kelompok_anggaran,
                tipe_kegiatan: form.tipe_kegiatan.trim(),
                tanggal_kegiatan: tanggalValue,
                pagu: form.pagu.trim(),
                serapan: form.serapan.trim(),
                tahap_pencairan: form.tahap_pencairan,
                status_kegiatan: form.status_kegiatan,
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
        :title="isEditMode ? 'Edit Rincian Pos RENJA' : 'Tambah Pos Kegiatan RENJA'"
        :description="`Tahun Anggaran ${props.activeTahun ?? '—'}. ${isEditMode ? 'Rincian kegiatan dan tanggal dapat diperbarui; pagu tetap terkunci.' : 'Pagu semula akan otomatis disamakan dengan pagu awal.'}`"
        class="max-w-xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="renjaKodeInput">Kode Kegiatan *</Label>
                    <Input
                        id="renjaKodeInput"
                        v-model="form.kode_kegiatan"
                        required
                        placeholder="RJ-2026-01"
                        :invalid="Boolean(firstFieldError(errors, 'kode_kegiatan'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'kode_kegiatan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'kode_kegiatan') }}
                    </p>
                </div>

                <div>
                    <Label for="renjaProgramSelect">Kaitkan ke Program Kerja (Opsional)</Label>
                    <Select
                        id="renjaProgramSelect"
                        v-model="form.program_id"
                        :invalid="Boolean(firstFieldError(errors, 'program_id'))"
                    >
                        <option value="">Tanpa Tautan Program</option>
                        <option
                            v-for="prog in props.programs"
                            :key="prog.id"
                            :value="String(prog.id)"
                        >
                            {{ prog.kode_program }} — {{ prog.nama_program }}
                        </option>
                    </Select>
                    <p v-if="firstFieldError(errors, 'program_id')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'program_id') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="renjaNamaInput">Uraian / Nama Kegiatan *</Label>
                <Input
                    id="renjaNamaInput"
                    v-model="form.nama_kegiatan"
                    required
                    placeholder="Contoh: Rapat Koordinasi Pengawasan..."
                    :invalid="Boolean(firstFieldError(errors, 'nama_kegiatan'))"
                />
                <p v-if="firstFieldError(errors, 'nama_kegiatan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'nama_kegiatan') }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <Label for="renjaKelompokSelect">Kelompok Anggaran *</Label>
                    <Select
                        id="renjaKelompokSelect"
                        v-model="form.kelompok_anggaran"
                        :invalid="Boolean(firstFieldError(errors, 'kelompok_anggaran'))"
                    >
                        <option value="Non-Operasional">Non-Operasional</option>
                        <option value="Operasional">Operasional</option>
                    </Select>
                </div>

                <div>
                    <Label for="renjaTipeInput">Tipe Kegiatan *</Label>
                    <Input
                        id="renjaTipeInput"
                        v-model="form.tipe_kegiatan"
                        required
                        placeholder="Rapat Biasa / Perjalanan Dinas"
                        :invalid="Boolean(firstFieldError(errors, 'tipe_kegiatan'))"
                    />
                </div>

                <div>
                    <Label for="renjaTanggalInput">Tanggal Pelaksanaan</Label>
                    <Input
                        id="renjaTanggalInput"
                        ref="tanggalInputRef"
                        v-model="form.tanggal_kegiatan"
                        type="date"
                        :invalid="Boolean(firstFieldError(errors, 'tanggal_kegiatan'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'tanggal_kegiatan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'tanggal_kegiatan') }}
                    </p>
                </div>
            </div>

            <!-- Budget Section: Unlocked on Create, Strictly Locked (Read-Only + Lock Icon) on Edit -->
            <div v-if="isEditMode" class="rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50/60 dark:bg-amber-950/20 p-3.5 space-y-2.5">
                <p class="text-[11px] font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                    <Lock class="w-3.5 h-3.5 shrink-0" />
                    <span>Perubahan pagu hanya dapat diproses melalui Revisi POK</span>
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <Label for="renjaPaguLockedInput" class="flex items-center gap-1">
                            <Lock class="w-3 h-3 text-amber-700 dark:text-amber-300" />
                            <span>Pagu Terkunci (Rp)</span>
                        </Label>
                        <Input
                            id="renjaPaguLockedInput"
                            :model-value="formatRupiah(form.pagu)"
                            readonly
                            disabled
                            class="font-mono tabular-nums"
                        />
                    </div>
                    <div>
                        <Label for="renjaPaguSemulaLockedInput" class="flex items-center gap-1">
                            <Lock class="w-3 h-3 text-amber-700 dark:text-amber-300" />
                            <span>Pagu Semula Terkunci (Rp)</span>
                        </Label>
                        <Input
                            id="renjaPaguSemulaLockedInput"
                            :model-value="formatRupiah(form.pagu_semula)"
                            readonly
                            disabled
                            class="font-mono tabular-nums"
                        />
                    </div>
                </div>
            </div>

            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="renjaPaguInput">Pagu Anggaran (Rp) *</Label>
                    <Input
                        id="renjaPaguInput"
                        v-model="form.pagu"
                        required
                        placeholder="25000000.00"
                        :invalid="Boolean(firstFieldError(errors, 'pagu'))"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'pagu')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'pagu') }}
                    </p>
                </div>

                <div>
                    <Label for="renjaSerapanInput">Serapan Awal (Rp) *</Label>
                    <Input
                        id="renjaSerapanInput"
                        v-model="form.serapan"
                        required
                        placeholder="0.00"
                        :invalid="Boolean(firstFieldError(errors, 'serapan'))"
                        class="font-mono tabular-nums"
                    />
                    <p v-if="firstFieldError(errors, 'serapan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'serapan') }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="renjaTahapSelect">Tahap Pencairan *</Label>
                    <Select
                        id="renjaTahapSelect"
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
                    <Label for="renjaStatusSelect">Status Kegiatan *</Label>
                    <Select
                        id="renjaStatusSelect"
                        v-model="form.status_kegiatan"
                        :invalid="Boolean(firstFieldError(errors, 'status_kegiatan'))"
                    >
                        <option value="BELUM TERLAKSANA">BELUM TERLAKSANA</option>
                        <option value="BERJALAN">BERJALAN</option>
                        <option value="TERLAKSANA DAN TERSERAP">TERLAKSANA DAN TERSERAP</option>
                        <option value="TERLAKSANA BELUM TERSERAP">TERLAKSANA BELUM TERSERAP</option>
                        <option value="POTENSI GESER">POTENSI GESER</option>
                    </Select>
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan Kegiatan') }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
