<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { ShieldCheck } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { CreateUserPayload, UpdateUserPayload } from '@/Composables/useUserManagement';
import type { UserItem, UserRole } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editingUser: UserItem | null;
    canManageElevated: boolean;
    onSubmitCreate: (payload: CreateUserPayload) => Promise<void>;
    onSubmitUpdate: (userId: number, payload: UpdateUserPayload) => Promise<void>;
}>();

const form = reactive({
    nip: '',
    nama_lengkap: '',
    jabatan: 'Staf Pelaksana',
    email: '',
    role: 'User' as UserRole,
    is_active: true,
    actor_password: '',
    actor_totp_code: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const isEditMode = computed<boolean>(() => props.editingUser !== null);

const requiresMasterReauth = computed<boolean>(() => {
    if (!props.canManageElevated) {
        return false;
    }
    const targetOldRole = props.editingUser?.role;
    return form.role === 'Master' || form.role === 'Admin' || targetOldRole === 'Master' || targetOldRole === 'Admin';
});

const availableRoles = computed<UserRole[]>(() =>
    props.canManageElevated ? ['User', 'Admin', 'Master'] : ['User'],
);

watch(
    () => [open.value, props.editingUser] as const,
    ([isOpen, target]) => {
        if (!isOpen) {
            return;
        }
        errors.value = {};
        generalError.value = null;
        form.actor_password = '';
        form.actor_totp_code = '';

        if (target) {
            form.nip = target.nip ?? '';
            form.nama_lengkap = target.nama_lengkap;
            form.jabatan = target.jabatan;
            form.email = target.email;
            form.role = target.role;
            form.is_active = target.is_active;
        } else {
            form.nip = '';
            form.nama_lengkap = '';
            form.jabatan = 'Staf Pelaksana';
            form.email = '';
            form.role = 'User';
            form.is_active = true;
        }
    },
);

async function submitForm(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        if (props.editingUser) {
            await props.onSubmitUpdate(props.editingUser.id, {
                nip: form.nip.trim() || null,
                nama_lengkap: form.nama_lengkap.trim(),
                jabatan: form.jabatan.trim(),
                role: form.role,
                is_active: form.is_active,
                actor_password: requiresMasterReauth.value ? form.actor_password : null,
                actor_totp_code: requiresMasterReauth.value ? form.actor_totp_code.trim() : null,
            });
        } else {
            await props.onSubmitCreate({
                nip: form.nip.trim() || null,
                nama_lengkap: form.nama_lengkap.trim(),
                jabatan: form.jabatan.trim() || 'Staf Pelaksana',
                email: form.email.trim(),
                role: form.role,
                is_active: form.is_active,
                actor_password: requiresMasterReauth.value ? form.actor_password : null,
                actor_totp_code: requiresMasterReauth.value ? form.actor_totp_code.trim() : null,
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
        :title="isEditMode ? 'Edit Akun Pengguna' : 'Tambah Pegawai / Akun Internal'"
        description="Tanpa sekat divisi. Pembuatan akun otomatis menerbitkan sandi acak 16 karakter tampil satu kali."
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="userNipInput">NIP Pegawai (Opsional)</Label>
                    <Input
                        id="userNipInput"
                        v-model="form.nip"
                        placeholder="Contoh: 199501012022031001"
                        :invalid="Boolean(firstFieldError(errors, 'nip'))"
                        class="font-mono"
                    />
                    <p v-if="firstFieldError(errors, 'nip')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'nip') }}
                    </p>
                </div>

                <div>
                    <Label for="userRoleSelect">Peran Sistem *</Label>
                    <Select
                        id="userRoleSelect"
                        v-model="form.role"
                        :invalid="Boolean(firstFieldError(errors, 'role'))"
                    >
                        <option v-for="roleOption in availableRoles" :key="roleOption" :value="roleOption">
                            {{ roleOption }}
                        </option>
                    </Select>
                    <p v-if="firstFieldError(errors, 'role')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'role') }}
                    </p>
                </div>
            </div>

            <div>
                <Label for="userNamaInput">Nama Lengkap *</Label>
                <Input
                    id="userNamaInput"
                    v-model="form.nama_lengkap"
                    required
                    placeholder="Contoh: Ahmad Fauzi, S.H."
                    :invalid="Boolean(firstFieldError(errors, 'nama_lengkap'))"
                />
                <p v-if="firstFieldError(errors, 'nama_lengkap')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'nama_lengkap') }}
                </p>
            </div>

            <div>
                <Label for="userJabatanInput">Jabatan *</Label>
                <Input
                    id="userJabatanInput"
                    v-model="form.jabatan"
                    required
                    placeholder="Contoh: Staf Pelaksana Pengawasan"
                    :invalid="Boolean(firstFieldError(errors, 'jabatan'))"
                />
                <p v-if="firstFieldError(errors, 'jabatan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'jabatan') }}
                </p>
            </div>

            <div>
                <Label for="userEmailInput">Email Kedinasan *</Label>
                <Input
                    id="userEmailInput"
                    v-model="form.email"
                    type="email"
                    required
                    :disabled="isEditMode"
                    placeholder="nama@bojonegoro.bawaslu.go.id"
                    :invalid="Boolean(firstFieldError(errors, 'email'))"
                    class="font-mono"
                />
                <p v-if="firstFieldError(errors, 'email')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'email') }}
                </p>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input
                    id="userActiveCheckbox"
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-[#881337] focus:ring-[#881337]"
                >
                <label for="userActiveCheckbox" class="text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                    Status akun aktif (Admin aktif dibatasi maksimal 1 orang oleh database)
                </label>
            </div>

            <!-- Master Re-Authentication Section for Elevated Accounts -->
            <div
                v-if="requiresMasterReauth"
                class="rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50/70 dark:bg-amber-950/20 p-3.5 space-y-2.5"
            >
                <p class="text-[11px] font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                    <ShieldCheck class="w-3.5 h-3.5 shrink-0" />
                    <span>Konfirmasi Ulang Keamanan Master (Wajib untuk Peran Admin/Master)</span>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <Label for="userActorPassword">Sandi Master Saat Ini *</Label>
                        <Input
                            id="userActorPassword"
                            v-model="form.actor_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            :invalid="Boolean(firstFieldError(errors, 'actor_password'))"
                        />
                        <p v-if="firstFieldError(errors, 'actor_password')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                            {{ firstFieldError(errors, 'actor_password') }}
                        </p>
                    </div>
                    <div>
                        <Label for="userActorTotp">Kode TOTP 6 Digit *</Label>
                        <Input
                            id="userActorTotp"
                            v-model="form.actor_totp_code"
                            required
                            placeholder="123456"
                            autocomplete="one-time-code"
                            :invalid="Boolean(firstFieldError(errors, 'actor_totp_code'))"
                            class="font-mono"
                        />
                        <p v-if="firstFieldError(errors, 'actor_totp_code')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                            {{ firstFieldError(errors, 'actor_totp_code') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Buat Akun') }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
