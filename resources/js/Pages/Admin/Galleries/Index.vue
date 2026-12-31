<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { galleryCategoryLabel } from '@/utils/format';
import type { Gallery, Paginated } from '@/types';

defineProps<{
    galleries: Paginated<Gallery>;
}>();

const createOpen = ref(false);
const form = useForm({
    title: '',
    category: 'kegiatan',
    description: '',
    is_published: true,
    cover: null as File | null,
});

function setCover(files: File[]) {
    form.cover = files[0] ?? null;
}

function submit() {
    form.post('/admin/galleries', {
        forceFormData: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <AdminLayout title="Galeri Dokumentasi" subtitle="Kelola album foto dan video kegiatan desa.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="createOpen = true">
                Buat Album Baru
            </button>
        </template>

        <div v-if="galleries.data.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <Link
                v-for="album in galleries.data"
                :key="album.id"
                :href="`/admin/galleries/${album.id}`"
                class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden hover:border-[#2563EB] transition-colors"
            >
                <div class="aspect-[4/3] bg-[#F1F5F9] overflow-hidden flex items-center justify-center">
                    <img v-if="album.cover_url" :src="album.cover_url" :alt="album.title" width="600" height="450" class="w-full h-full object-cover" />
                    <span v-else class="text-xs text-[#64748B]">Belum ada foto sampul</span>
                </div>
                <div class="p-4">
                    <div class="flex items-center justify-between gap-2">
                        <StatusBadge :label="galleryCategoryLabel(album.category)" tone="info" />
                        <span class="text-xs text-[#475569]">{{ album.items_count ?? 0 }} media</span>
                    </div>
                    <h2 class="mt-2.5 text-base font-bold text-[#0F172A]">{{ album.title }}</h2>
                    <p class="mt-1 text-xs text-[#64748B]">{{ album.is_published ? 'Dipublikasikan' : 'Draft tersembunyi' }}</p>
                </div>
            </Link>
        </div>

        <EmptyState v-else title="Belum ada album galeri" description="Buat album baru untuk mulai mengunggah foto atau tautan video kegiatan." />
        <Pagination :links="galleries.links" :from="galleries.from" :to="galleries.to" :total="galleries.total" />

        <ModalDialog :open="createOpen" title="Buat Album Galeri" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="gal-title" class="block text-sm font-medium mb-1">Nama Album</label>
                    <input id="gal-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="gal-cat" class="block text-sm font-medium mb-1">Kategori</label>
                    <select id="gal-cat" v-model="form.category" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                        <option value="kegiatan">Kegiatan</option>
                        <option value="pembangunan">Pembangunan</option>
                        <option value="wisata">Wisata</option>
                        <option value="pemerintahan">Pemerintahan</option>
                    </select>
                </div>
                <div>
                    <label for="gal-desc" class="block text-sm font-medium mb-1">Deskripsi</label>
                    <textarea id="gal-desc" v-model="form.description" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div>
                    <label for="gal-cover" class="block text-sm font-medium mb-1">Foto Sampul (opsional)</label>
                    <FilePicker id="gal-cover" accept="image/png,image/jpeg,image/webp" button-label="Pilih Foto Sampul" @change="setCover" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_published" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                    <span>Publikasikan album di website</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan Album</button>
                </div>
            </form>
        </ModalDialog>
    </AdminLayout>
</template>
