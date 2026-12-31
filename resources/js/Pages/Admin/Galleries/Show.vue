<script setup lang="ts">
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { galleryCategoryLabel } from '@/utils/format';
import type { Gallery } from '@/types';

const props = defineProps<{
    gallery: Gallery;
}>();

const deleteAlbumOpen = ref(false);

const itemForm = useForm({
    media_type: 'photo' as 'photo' | 'video',
    file: null as File | null,
    video_url: '',
    caption: '',
});

function setFile(files: File[]) {
    itemForm.file = files[0] ?? null;
}

function addItem() {
    itemForm.post(`/admin/galleries/${props.gallery.id}/items`, {
        forceFormData: true,
        onSuccess: () => {
            itemForm.reset('file', 'video_url', 'caption');
        },
    });
}

function removeItem(itemId: number) {
    router.delete(`/admin/galleries/${props.gallery.id}/items/${itemId}`);
}

function removeAlbum() {
    router.delete(`/admin/galleries/${props.gallery.id}`);
}
</script>

<template>
    <AdminLayout :title="gallery.title" :subtitle="galleryCategoryLabel(gallery.category)">
        <template #actions>
            <Link href="/admin/galleries" class="min-h-[42px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium">
                Kembali
            </Link>
            <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#FECACA] bg-white text-sm font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteAlbumOpen = true">
                Hapus Album
            </button>
        </template>

        <form class="bg-white border border-[#E2E8F0] rounded-xl p-6 mb-6 space-y-4" @submit.prevent="addItem">
            <h2 class="text-base font-bold text-[#0F172A]">Tambah Foto atau Video</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="gi-type" class="block text-sm font-medium mb-1">Jenis Media</label>
                    <select id="gi-type" v-model="itemForm.media_type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                        <option value="photo">Foto</option>
                        <option value="video">Tautan Video</option>
                    </select>
                </div>
                <div v-if="itemForm.media_type === 'photo'" class="md:col-span-2">
                    <label for="gi-file" class="block text-sm font-medium mb-1">Unggah Foto (maks 4MB)</label>
                    <FilePicker id="gi-file" accept="image/png,image/jpeg,image/webp" required button-label="Pilih Foto" @change="setFile" />
                    <p v-if="itemForm.errors.file" class="text-xs text-[#B91C1C] mt-1">{{ itemForm.errors.file }}</p>
                </div>
                <div v-else class="md:col-span-2">
                    <label for="gi-url" class="block text-sm font-medium mb-1">URL Video (YouTube, dll.)</label>
                    <input id="gi-url" v-model="itemForm.video_url" type="url" required placeholder="https://..." class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="itemForm.errors.video_url" class="text-xs text-[#B91C1C] mt-1">{{ itemForm.errors.video_url }}</p>
                </div>
                <div>
                    <label for="gi-cap" class="block text-sm font-medium mb-1">Keterangan</label>
                    <input id="gi-cap" v-model="itemForm.caption" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
            </div>
            <button type="submit" :disabled="itemForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60">
                Tambahkan ke Album
            </button>
        </form>

        <div v-if="gallery.items && gallery.items.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div v-for="item in gallery.items" :key="item.id" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col">
                <div v-if="item.media_type === 'photo' && item.file_url" class="aspect-[4/3] bg-[#F1F5F9]">
                    <img :src="item.file_url" :alt="item.caption || gallery.title" width="400" height="300" class="w-full h-full object-cover" />
                </div>
                <div v-else class="aspect-[4/3] bg-[#173B70] text-white flex items-center justify-center p-4 text-xs text-center break-all">
                    {{ item.video_url }}
                </div>
                <div class="p-3.5 flex items-center justify-between gap-2 mt-auto">
                    <p class="text-xs text-[#334155] truncate">{{ item.caption || 'Tanpa keterangan' }}</p>
                    <button type="button" class="text-xs font-medium text-[#B91C1C] hover:underline shrink-0" @click="removeItem(item.id)">
                        Hapus
                    </button>
                </div>
            </div>
        </div>
        <EmptyState v-else title="Album masih kosong" description="Gunakan formulir di atas untuk menambahkan foto atau tautan video." />

        <ConfirmDialog :open="deleteAlbumOpen" title="Hapus Album" :message="`Hapus album '${gallery.title}' beserta seluruh isinya?`" confirm-label="Ya, Hapus" danger @confirm="removeAlbum" @cancel="deleteAlbumOpen = false" />
    </AdminLayout>
</template>
