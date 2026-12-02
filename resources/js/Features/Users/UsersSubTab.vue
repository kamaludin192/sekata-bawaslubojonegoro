<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { KeyRound, Pencil, Power, UserPlus } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Table from '@/Components/ui/Table.vue';
import OneTimePasswordModal from '@/Features/Users/OneTimePasswordModal.vue';
import ResetSecurityModal from '@/Features/Users/ResetSecurityModal.vue';
import UserFormModal from '@/Features/Users/UserFormModal.vue';
import {
    useUserManagement,
    type CreateUserPayload,
    type MasterReauthPayload,
    type UpdateUserPayload,
} from '@/Composables/useUserManagement';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type { UserItem, WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const {
    users,
    loading,
    error,
    fetchUsers,
    createUser,
    updateUser,
    toggleUserActive,
    resetUserSecurity,
} = useUserManagement();
const { showToast } = useWorkspaceToast();

const formModalOpen = ref<boolean>(false);
const editingUser = ref<UserItem | null>(null);

const otpModalOpen = ref<boolean>(false);
const revealedUser = ref<UserItem | null>(null);
const revealedPassword = ref<string>('');

const securityModalOpen = ref<boolean>(false);
const securityTarget = ref<UserItem | null>(null);
const securityMode = ref<'reset_security' | 'toggle_active'>('reset_security');

const canManageElevated = computed<boolean>(() => props.permissions.canManageMasterOrAdminUsers);

function canTouchTarget(target: UserItem): boolean {
    if (canManageElevated.value) {
        return true;
    }
    return target.role === 'User';
}

function roleBadgeVariant(role: UserItem['role']) {
    if (role === 'Master') {
        return 'rose' as const;
    }
    if (role === 'Admin') {
        return 'slateDark' as const;
    }
    return 'success' as const;
}

function openCreateModal(): void {
    editingUser.value = null;
    formModalOpen.value = true;
}

function openEditModal(user: UserItem): void {
    editingUser.value = user;
    formModalOpen.value = true;
}

function openSecurityModal(user: UserItem, mode: 'reset_security' | 'toggle_active'): void {
    securityTarget.value = user;
    securityMode.value = mode;
    securityModalOpen.value = true;
}

async function handleCreateSubmit(payload: CreateUserPayload): Promise<void> {
    const result = await createUser(payload);
    revealedUser.value = result.user;
    revealedPassword.value = result.temporary_password;
    otpModalOpen.value = true;
    showToast(`Akun ${result.user.nama_lengkap} berhasil dibuat.`, 'success');
}

async function handleUpdateSubmit(userId: number, payload: UpdateUserPayload): Promise<void> {
    const updated = await updateUser(userId, payload);
    showToast(`Profil ${updated.nama_lengkap} berhasil diperbarui.`, 'success');
}

async function handleSecurityConfirm(target: UserItem, reauth: MasterReauthPayload): Promise<void> {
    if (securityMode.value === 'reset_security') {
        const result = await resetUserSecurity(target.id, reauth);
        revealedUser.value = result.user;
        revealedPassword.value = result.temporary_password;
        otpModalOpen.value = true;
        showToast(`Keamanan akun ${result.user.nama_lengkap} berhasil direset.`, 'success');
        return;
    }

    const updated = await toggleUserActive(target.id, !target.is_active, reauth);
    showToast(
        updated.is_active
            ? `Akun ${updated.nama_lengkap} diaktifkan kembali.`
            : `Akun ${updated.nama_lengkap} dinonaktifkan dan sesi dicabut.`,
        'success',
    );
}

onMounted(() => {
    fetchUsers();
});
</script>

<template>
    <div class="space-y-4">
        <Card class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                    Manajemen Pengguna &amp; Hak Akses (Master / Admin / User)
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Tanpa sekat divisi dan dibatasi maksimal 1 akun Administrator (Admin) aktif pada level database.
                </p>
            </div>
            <Button variant="default" size="sm" class="shrink-0" @click="openCreateModal">
                <UserPlus class="w-3.5 h-3.5" />
                <span>Tambah Pegawai / Akun</span>
            </Button>
        </Card>

        <Alert v-if="error" variant="error" role="alert">
            <span>{{ error }}</span>
        </Alert>

        <Table>
            <thead>
                <tr class="bg-slate-50 dark:bg-[#0F172A] border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                    <th class="py-3 px-4">NIP / Nama Lengkap</th>
                    <th class="py-3 px-4">Jabatan</th>
                    <th class="py-3 px-4">Email Kedinasan</th>
                    <th class="py-3 px-4">Peran</th>
                    <th class="py-3 px-4">Keamanan 2FA</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                <tr v-if="loading && users.length === 0">
                    <td colspan="7" class="py-8 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat daftar akun internal...
                    </td>
                </tr>
                <tr
                    v-for="user in users"
                    :key="user.id"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors"
                >
                    <td class="py-3 px-4">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ user.nama_lengkap }}</p>
                        <p class="text-[11px] font-mono tabular-nums text-slate-500 dark:text-slate-400">
                            {{ user.nip ? `NIP. ${user.nip}` : 'Tanpa NIP' }}
                        </p>
                    </td>
                    <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                        {{ user.jabatan }}
                    </td>
                    <td class="py-3 px-4 font-mono text-[11px] text-[#881337] dark:text-[#FDA4AF]">
                        {{ user.email }}
                    </td>
                    <td class="py-3 px-4">
                        <Badge :variant="roleBadgeVariant(user.role)">
                            {{ user.role }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex flex-wrap gap-1">
                            <Badge v-if="user.must_change_password" variant="warning">Wajib Ganti Sandi</Badge>
                            <Badge v-else-if="user.two_factor_confirmed" variant="success">2FA Aktif</Badge>
                            <Badge v-else variant="info">Belum Setup 2FA</Badge>
                        </div>
                    </td>
                    <td class="py-3 px-4">
                        <Badge :variant="user.is_active ? 'success' : 'danger'">
                            {{ user.is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </Badge>
                    </td>
                    <td class="py-3 px-4 text-center">
                        <div v-if="canTouchTarget(user)" class="inline-flex flex-wrap items-center justify-center gap-1.5">
                            <Button variant="outline" size="sm" title="Edit Profil" @click="openEditModal(user)">
                                <Pencil class="w-3 h-3" />
                                <span>Edit</span>
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                title="Reset Sandi & 2FA"
                                @click="openSecurityModal(user, 'reset_security')"
                            >
                                <KeyRound class="w-3 h-3" />
                                <span>Reset</span>
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                :title="user.is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun'"
                                @click="openSecurityModal(user, 'toggle_active')"
                            >
                                <Power class="w-3 h-3" />
                                <span>{{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                            </Button>
                        </div>
                        <span v-else class="text-[11px] text-slate-400 dark:text-slate-500">
                            Khusus Master
                        </span>
                    </td>
                </tr>
            </tbody>
        </Table>

        <UserFormModal
            v-model:open="formModalOpen"
            :editing-user="editingUser"
            :can-manage-elevated="canManageElevated"
            :on-submit-create="handleCreateSubmit"
            :on-submit-update="handleUpdateSubmit"
        />

        <ResetSecurityModal
            v-model:open="securityModalOpen"
            :target-user="securityTarget"
            :mode="securityMode"
            :on-confirm="handleSecurityConfirm"
        />

        <OneTimePasswordModal
            v-model:open="otpModalOpen"
            :user="revealedUser"
            :temporary-password="revealedPassword"
        />
    </div>
</template>
