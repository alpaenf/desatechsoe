<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { galleryCategoryLabel } from '@/utils/format';
import type { Gallery, Paginated } from '@/types';

defineProps<{
    galleries: Paginated<Gallery>;
    filters: { kategori: string };
}>();

const categories = ['kegiatan', 'pembangunan', 'wisata', 'pemerintahan'];

function filterCategory(kategori: string) {
    router.get('/galeri', { kategori: kategori || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Galeri Dokumentasi Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7">
                <h1 class="text-3xl font-bold text-[#0F172A]">Galeri Dokumentasi</h1>
                <p class="mt-2 text-base text-[#475569]">Album foto dan video kegiatan, pembangunan, wisata, dan pemerintahan desa.</p>

                <div class="mt-6 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                        :class="!filters.kategori ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                        @click="filterCategory('')"
                    >
                        Semua Album
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                        :class="filters.kategori === cat ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                        @click="filterCategory(cat)"
                    >
                        {{ galleryCategoryLabel(cat) }}
                    </button>
                </div>
            </header>

            <div v-if="galleries.data.length > 0" class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <Link
                    v-for="album in galleries.data"
                    :key="album.id"
                    :href="`/galeri/${album.slug}`"
                    class="group bg-white border border-[#E2E8F0] rounded-xl overflow-hidden hover:border-[#2563EB] transition-colors"
                >
                    <div class="aspect-[4/3] bg-[#F1F5F9] overflow-hidden flex items-center justify-center">
                        <img
                            v-if="album.cover_url"
                            :src="album.cover_url"
                            :alt="album.title"
                            width="600"
                            height="450"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="text-sm text-[#64748B]">Belum ada foto sampul</span>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <StatusBadge :label="galleryCategoryLabel(album.category)" tone="info" />
                            <span class="text-xs text-[#475569]">{{ album.items_count ?? 0 }} media</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-[#0F172A] group-hover:text-[#1D4ED8]">
                            {{ album.title }}
                        </h2>
                        <p v-if="album.description" class="mt-1.5 text-sm text-[#475569] line-clamp-2">
                            {{ album.description }}
                        </p>
                    </div>
                </Link>
            </div>

            <div v-else class="mt-8">
                <EmptyState
                    title="Belum ada album galeri"
                    description="Album dokumentasi kegiatan desa akan muncul di halaman ini setelah dipublikasikan."
                />
            </div>

            <Pagination :links="galleries.links" :from="galleries.from" :to="galleries.to" :total="galleries.total" />
        </div>
    </PublicLayout>
</template>
