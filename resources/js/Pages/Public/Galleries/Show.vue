<script setup lang="ts">
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ExternalLink } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { galleryCategoryLabel } from '@/utils/format';
import type { Gallery, GalleryItem } from '@/types';

defineProps<{
    gallery: Gallery;
}>();

const selectedPhoto = ref<GalleryItem | null>(null);
</script>

<template>
    <PublicLayout :title="gallery.title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <Link href="/galeri" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#475569] hover:text-[#0F172A]">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                <span>Kembali ke galeri</span>
            </Link>

            <header class="mt-6 pb-6 border-b border-[#E2E8F0]">
                <StatusBadge :label="galleryCategoryLabel(gallery.category)" tone="info" />
                <h1 class="mt-3 text-3xl font-bold text-[#0F172A]">{{ gallery.title }}</h1>
                <p v-if="gallery.description" class="mt-2 text-base text-[#475569] max-w-3xl">
                    {{ gallery.description }}
                </p>
            </header>

            <div v-if="gallery.items && gallery.items.length > 0" class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="item in gallery.items"
                    :key="item.id"
                    class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden"
                >
                    <button
                        v-if="item.media_type === 'photo' && item.file_url"
                        type="button"
                        class="block w-full text-left"
                        :aria-label="`Perbesar foto: ${item.caption || gallery.title}`"
                        @click="selectedPhoto = item"
                    >
                        <div class="aspect-[4/3] bg-[#F1F5F9] overflow-hidden">
                            <img
                                :src="item.file_url"
                                :alt="item.caption || gallery.title"
                                width="600"
                                height="450"
                                loading="lazy"
                                class="w-full h-full object-cover"
                            />
                        </div>
                    </button>

                    <div v-else-if="item.media_type === 'video' && item.video_url" class="aspect-[4/3] bg-[#173B70] text-white flex flex-col items-center justify-center p-5 text-center">
                        <p class="text-sm font-semibold">Tautan Video Dokumentasi</p>
                        <a
                            :href="item.video_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3 min-h-[40px] px-4 inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8]"
                        >
                            <span>Buka Video</span>
                            <ExternalLink class="w-4 h-4" aria-hidden="true" />
                        </a>
                    </div>

                    <p v-if="item.caption" class="px-4 py-3 text-sm text-[#334155]">
                        {{ item.caption }}
                    </p>
                </div>
            </div>

            <div v-else class="mt-8">
                <EmptyState
                    title="Belum ada foto atau video di album ini"
                    description="Petugas desa dapat mengunggah dokumentasi melalui dashboard admin pada menu Galeri."
                />
            </div>

            <ModalDialog
                :open="Boolean(selectedPhoto)"
                :title="selectedPhoto?.caption || gallery.title"
                max-width="2xl"
                @close="selectedPhoto = null"
            >
                <img
                    v-if="selectedPhoto?.file_url"
                    :src="selectedPhoto.file_url"
                    :alt="selectedPhoto.caption || gallery.title"
                    width="1200"
                    height="900"
                    class="w-full h-auto rounded-lg"
                />
            </ModalDialog>
        </div>
    </PublicLayout>
</template>
