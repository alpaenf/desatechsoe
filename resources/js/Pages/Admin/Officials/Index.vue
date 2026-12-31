<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { positionGroupLabel } from '@/utils/format';
import type { Official, Paginated } from '@/types';

defineProps<{
    officials: Paginated<Official>;
    filters: { group: string };
}>();

const modalOpen = ref(false);
const editing = ref<Official | null>(null);
const deleteTarget = ref<Official | null>(null);

const form = useForm({
    name: '',
    position: '',
    position_group: 'kasi_kaur',
    nip: '',
    term_period: '',
    duties: '',
    phone_public: '',
    sort_order: 0,
    is_active: true,
    photo: null as File | null,
});

function setPhoto(files: File[]) {
    form.photo = files[0] ?? null;
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.position_group = 'kasi_kaur';
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(item: Official) {
    editing.value = item;
    form.name = item.name;
    form.position = item.position;
    form.position_group = item.position_group;
    form.nip = item.nip ?? '';
    form.term_period = item.term_period ?? '';
    form.duties = item.duties ?? '';
    form.phone_public = item.phone_public ?? '';
    form.sort_order = item.sort_order;
    form.is_active = item.is_active;
    form.photo = null;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.post(`/admin/officials/${editing.value.id}`, { forceFormData: true, onSuccess: () => { modalOpen.value = false; } });
    } else {
        form.post('/admin/officials', { forceFormData: true, onSuccess: () => { modalOpen.value = false; form.reset(); } });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/officials/${deleteTarget.value.id}`, { onFinish: () => { deleteTarget.value = null; } });
}
</script>

<template>
    <AdminLayout title="Perangkat Desa" subtitle="Kelola struktur aparatur pemerintah desa, masa jabatan, dan foto profil.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Perangkat
            </button>
        </template>

        <div v-if="officials.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Nama & Jabatan</th>
                            <th class="py-3 px-4 font-semibold">Kelompok</th>
                            <th class="py-3 px-4 font-semibold">Masa Jabatan</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="person in officials.data" :key="person.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ person.name }}</p>
                                <p class="text-xs text-[#475569]">{{ person.position }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ positionGroupLabel(person.position_group) }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ person.term_period || '-' }}</td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="person.is_active ? 'Aktif' : 'Nonaktif'" :tone="person.is_active ? 'success' : 'neutral'" />
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="openEdit(person)">Edit</button>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = person">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada perangkat desa" description="Tambahkan data kepala desa, sekdes, kasi/kaur, atau kepala dusun." />
        <Pagination :links="officials.links" :from="officials.from" :to="officials.to" :total="officials.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Perangkat Desa' : 'Tambah Perangkat Desa'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="of-name" class="block text-sm font-medium mb-1">Nama Lengkap</label>
                        <input id="of-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="of-pos" class="block text-sm font-medium mb-1">Jabatan</label>
                        <input id="of-pos" v-model="form.position" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="of-group" class="block text-sm font-medium mb-1">Kelompok</label>
                        <select id="of-group" v-model="form.position_group" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="kepala_desa">Kepala Desa</option>
                            <option value="sekretaris">Sekretaris Desa</option>
                            <option value="kasi_kaur">Kasi / Kaur</option>
                            <option value="kadus">Kepala Dusun</option>
                            <option value="bpd">BPD</option>
                            <option value="staff">Staf</option>
                        </select>
                    </div>
                    <div>
                        <label for="of-term" class="block text-sm font-medium mb-1">Masa Jabatan</label>
                        <input id="of-term" v-model="form.term_period" type="text" placeholder="2024 - 2032" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="of-phone" class="block text-sm font-medium mb-1">Kontak Publik</label>
                        <input id="of-phone" v-model="form.phone_public" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="of-sort" class="block text-sm font-medium mb-1">Urutan Tampil</label>
                        <input id="of-sort" v-model="form.sort_order" type="number" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="of-duties" class="block text-sm font-medium mb-1">Tugas dan Fungsi</label>
                    <textarea id="of-duties" v-model="form.duties" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div>
                    <label for="of-photo" class="block text-sm font-medium mb-1">Foto Profil (opsional)</label>
                    <FilePicker id="of-photo" accept="image/png,image/jpeg,image/webp" button-label="Pilih Foto Profil" @change="setPhoto" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                    <span>Aktif menjabat</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Perangkat" :message="`Hapus data '${deleteTarget?.name ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
