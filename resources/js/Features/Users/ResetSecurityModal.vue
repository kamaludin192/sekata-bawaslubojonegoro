<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { MasterReauthPayload } from '@/Composables/useUserManagement';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { UserItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    targetUser: UserItem | null;
    mode: 'reset_security' | 'toggle_active';
    onConfirm: (user: UserItem, reauth: MasterReauthPayload) => Promise<void>;
}>();

const reauth = reactive({
    actor_password: '',
    actor_totp_code: '',
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const needsMasterReauth = computed<boolean>(() => {
    if (!props.targetUser) {
        return false;
    }
    if (props.mode === 'reset_security') {
        return true;
    }
    return props.targetUser.role === 'Master' || props.targetUser.role === 'Admin';
});

const dialogTitle = computed<string>(() => {
    if (!props.targetUser) {
        return 'Konfirmasi Keamanan Akun';
    }
    if (props.mode === 'reset_security') {
        return 'Reset Sandi & 2FA Akun';
    }
    return props.targetUser.is_active ? 'Nonaktifkan Akun Pengguna' : 'Aktifkan Akun Pengguna';
});

const dialogDescription = computed<string>(() => {
    if (!props.targetUser) {
        return '';
    }
    if (props.mode === 'reset_security') {
        return `Mereset keamanan ${props.targetUser.nama_lengkap} (${props.targetUser.email}) akan menghapus secret 2FA lama, mencabut seluruh sesi aktif, dan menerbitkan sandi sementara 16 karakter tampil satu kali.`;
    }
    if (props.targetUser.is_active) {
        return `Menonaktifkan ${props.targetUser.nama_lengkap} akan langsung menghentikan seluruh sesi aktifnya.`;
    }
    return `Mengaktifkan kembali akun ${props.targetUser.nama_lengkap} (${props.targetUser.role}).`;
});

watch(open, (value) => {
    if (value) {
        reauth.actor_password = '';
        reauth.actor_totp_code = '';
        errors.value = {};
        generalError.value = null;
    }
});

async function handleConfirm(): Promise<void> {
    if (!props.targetUser) {
        return;
    }
    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onConfirm(
            props.targetUser,
            needsMasterReauth.value
                ? {
                      actor_password: reauth.actor_password,
                      actor_totp_code: reauth.actor_totp_code.trim(),
                  }
                : {},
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
    <Dialog v-model:open="open" :title="dialogTitle" :description="dialogDescription">
        <form class="space-y-3.5 text-xs" @submit.prevent="handleConfirm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <Alert v-if="needsMasterReauth" variant="warning">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>Aksi sensitif ini memerlukan konfirmasi ulang kata sandi &amp; kode TOTP Master Anda.</span>
            </Alert>

            <div v-if="needsMasterReauth" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="secConfirmPassword">Sandi Saat Ini *</Label>
                    <Input
                        id="secConfirmPassword"
                        v-model="reauth.actor_password"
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
                    <Label for="secConfirmTotp">Kode TOTP 6 Digit *</Label>
                    <Input
                        id="secConfirmTotp"
                        v-model="reauth.actor_totp_code"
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

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="destructive" size="sm" :disabled="submitting">
                    {{ submitting ? 'Memproses...' : 'Konfirmasi Aksi' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
