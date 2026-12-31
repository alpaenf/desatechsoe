<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { announcementCategoryLabel, formatDate } from '@/utils/format';
import type { Announcement, Paginated } from '@/types';

defineProps<{
    announcements: Paginated<Announcement>;
    filters: { q: string };
}>();

const modalOpen = ref(false);
const editing = ref<Announcement | null>(null);
const deleteTarget = ref<Announcement | null>(null);

const form = useForm({
    title: '',
    category: 'pelayanan',
    content: '',
    is_pinned: false,
    status: 'published',
    expires_at: '',
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.category = 'pelayanan';
    form.status = 'published';
    modalOpen.value = true;
}

function openEdit(item: Announcement) {
    editing.value = item;
    form.title = item.title;
    form.category = item.category;
    form.content = item.content;
    form.is_pinned = item.is_pinned;
    form.status = item.status;
    form.expires_at = item.expires_at ? item.expires_at.slice(0, 10) : '';
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/announcements/${editing.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/announcements', {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/announcements/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Pengumuman Desa" subtitle="Kelola pengumuman pemerintahan, pelayanan, bantuan, kegiatan, dan darurat.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Pengumuman
            </button>
        </template>

        <div v-if="announcements.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Judul</th>
                            <th class="py-3 px-4 font-semibold">Kategori</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold">Batas Tayang</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="item in announcements.data" :key="item.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ item.title }}</p>
                                <p v-if="item.is_pinned" class="text-xs text-[#B45309] font-medium">Disematkan di atas</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="announcementCategoryLabel(item.category)" :tone="item.category === 'darurat' ? 'danger' : 'info'" />
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="item.status === 'published' ? 'Terbit' : 'Draft'" :tone="item.status === 'published' ? 'success' : 'neutral'" />
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">
                                {{ item.expires_at ? formatDate(item.expires_at) : 'Tanpa batas' }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="openEdit(item)">
                                    Edit
                                </button>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = item">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada pengumuman" description="Tambahkan pengumuman resmi untuk ditampilkan kepada warga." />

        <Pagination :links="announcements.links" :from="announcements.from" :to="announcements.to" :total="announcements.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Pengumuman' : 'Tambah Pengumuman'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="ann-title" class="block text-sm font-medium mb-1">Judul Pengumuman</label>
                    <input id="ann-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="ann-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <select id="ann-cat" v-model="form.category" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="pemerintahan">Pemerintahan</option>
                            <option value="pelayanan">Pelayanan</option>
                            <option value="bantuan">Bantuan</option>
                            <option value="kegiatan">Kegiatan</option>
                            <option value="darurat">Darurat</option>
                        </select>
                    </div>
                    <div>
                        <label for="ann-status" class="block text-sm font-medium mb-1">Status</label>
                        <select id="ann-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="published">Terbit</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div>
                        <label for="ann-exp" class="block text-sm font-medium mb-1">Berlaku Sampai</label>
                        <input id="ann-exp" v-model="form.expires_at" type="date" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ann-content" class="block text-sm font-medium mb-1">Isi Pengumuman</label>
                    <textarea id="ann-content" v-model="form.content" rows="5" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_pinned" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                    <span>Sematkan di bagian atas halaman</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Pengumuman"
            :message="`Hapus pengumuman '${deleteTarget?.title ?? ''}'?`"
            confirm-label="Ya, Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
