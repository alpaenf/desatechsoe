<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission, roleLabel } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

interface UserRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    last_login_at: string | null;
    roles: Array<{ id: number; name: string }>;
}

const props = defineProps<{
    users: Paginated<UserRow>;
    roles: Array<{ id: number; name: string }>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'users.manage'));

const modalOpen = ref(false);
const editing = ref<UserRow | null>(null);
const deleteTarget = ref<UserRow | null>(null);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    role: props.roles[0]?.name ?? 'operator_desa',
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.role = 'operator_desa';
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(item: UserRow) {
    editing.value = item;
    form.name = item.name;
    form.email = item.email;
    form.phone = item.phone ?? '';
    form.password = '';
    form.role = item.roles[0]?.name ?? 'operator_desa';
    form.is_active = item.is_active;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/users/${editing.value.id}`, { onSuccess: () => { modalOpen.value = false; } });
    } else {
        form.post('/admin/users', { onSuccess: () => { modalOpen.value = false; form.reset(); } });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/users/${deleteTarget.value.id}`, { onFinish: () => { deleteTarget.value = null; } });
}
</script>

<template>
    <AdminLayout title="Pengguna & Hak Akses" subtitle="Atur akun petugas desa dan penetapan role RBAC.">
        <template v-if="canManage" #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Pengguna
            </button>
        </template>

        <div v-if="users.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Nama & Email</th>
                            <th class="py-3 px-4 font-semibold">Role</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold">Login Terakhir</th>
                            <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="u in users.data" :key="u.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ u.name }}</p>
                                <p class="text-xs text-[#475569]">{{ u.email }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="u.roles[0] ? roleLabel(u.roles[0].name) : 'Tanpa Role'" tone="info" />
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="u.is_active ? 'Aktif' : 'Nonaktif'" :tone="u.is_active ? 'success' : 'danger'" />
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569] whitespace-nowrap">
                                {{ u.last_login_at ? formatDate(u.last_login_at, true) : 'Belum pernah' }}
                            </td>
                            <td v-if="canManage" class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium" @click="openEdit(u)">Edit</button>
                                <button
                                    v-if="u.id !== page.props.auth.user?.id"
                                    type="button"
                                    class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C]"
                                    @click="deleteTarget = u"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada pengguna desa" description="Tambahkan akun perangkat atau operator sesuai perannya." />
        <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Pengguna' : 'Tambah Pengguna Baru'" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="u-name" class="block text-sm font-medium mb-1">Nama Lengkap</label>
                    <input id="u-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="u-email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="u-email" v-model="form.email" type="email" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="u-role" class="block text-sm font-medium mb-1">Role</label>
                    <select id="u-role" v-model="form.role" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                        <option v-for="r in roles" :key="r.id" :value="r.name">{{ roleLabel(r.name) }}</option>
                    </select>
                </div>
                <div>
                    <label for="u-pass" class="block text-sm font-medium mb-1">
                        {{ editing ? 'Kata Sandi Baru (kosongkan bila tidak diubah)' : 'Kata Sandi' }}
                    </label>
                    <input id="u-pass" v-model="form.password" type="password" :required="!editing" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.password" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.password }}</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                    <span>Akun aktif</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Pengguna" :message="`Hapus akun '${deleteTarget?.name ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
