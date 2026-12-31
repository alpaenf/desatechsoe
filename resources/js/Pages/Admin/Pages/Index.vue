<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import type { Paginated, StaticPage } from '@/types';

defineProps<{
    pages: Paginated<StaticPage>;
}>();

const modalOpen = ref(false);
const editing = ref<StaticPage | null>(null);
const deleteTarget = ref<StaticPage | null>(null);

const form = useForm({
    title: '',
    slug: '',
    content: '',
    meta_title: '',
    meta_description: '',
    is_published: true,
    show_in_menu: false,
    sort_order: 0,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_published = true;
    modalOpen.value = true;
}

function openEdit(item: StaticPage) {
    editing.value = item;
    form.title = item.title;
    form.slug = item.slug;
    form.content = item.content;
    form.meta_title = item.meta_title ?? '';
    form.meta_description = item.meta_description ?? '';
    form.is_published = item.is_published;
    form.show_in_menu = item.show_in_menu;
    form.sort_order = item.sort_order;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/pages/${editing.value.id}`, { onSuccess: () => { modalOpen.value = false; } });
    } else {
        form.post('/admin/pages', { onSuccess: () => { modalOpen.value = false; form.reset(); } });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/pages/${deleteTarget.value.id}`, { onFinish: () => { deleteTarget.value = null; } });
}
</script>

<template>
    <AdminLayout title="Halaman Statis" subtitle="Buat halaman informasi seperti Maklumat Pelayanan, SOP, atau Jam Layanan.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Halaman
            </button>
        </template>

        <div v-if="pages.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Judul Halaman</th>
                            <th class="py-3 px-4 font-semibold">URL</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold">Menu</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="item in pages.data" :key="item.id">
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ item.title }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]"><code>/halaman/{{ item.slug }}</code></td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="item.is_published ? 'Terbit' : 'Draft'" :tone="item.is_published ? 'success' : 'neutral'" />
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ item.show_in_menu ? 'Tampil di menu' : 'Tersembunyi' }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <a :href="`/halaman/${item.slug}`" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[36px] px-3 items-center rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]">Lihat</a>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="openEdit(item)">Edit</button>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = item">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada halaman statis" description="Tambahkan halaman custom seperti Maklumat Pelayanan atau SOP Layanan." />
        <Pagination :links="pages.links" :from="pages.from" :to="pages.to" :total="pages.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Halaman' : 'Tambah Halaman Statis'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="pg-title" class="block text-sm font-medium mb-1">Judul</label>
                        <input id="pg-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="pg-slug" class="block text-sm font-medium mb-1">Slug URL (opsional)</label>
                        <input id="pg-slug" v-model="form.slug" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="pg-content" class="block text-sm font-medium mb-1">Isi Halaman</label>
                    <textarea id="pg-content" v-model="form.content" rows="8" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="flex flex-wrap gap-5 text-sm">
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_published" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                        <span>Publikasikan</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.show_in_menu" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                        <span>Tampilkan di navigasi atas</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Halaman" :message="`Hapus halaman '${deleteTarget?.title ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
