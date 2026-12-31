<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Pin, Search } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { announcementCategoryLabel, formatDate } from '@/utils/format';
import type { Announcement, Paginated } from '@/types';

const props = defineProps<{
    announcements: Paginated<Announcement>;
    filters: {
        kategori: string;
        q: string;
    };
}>();

const search = ref(props.filters.q);
const categories = ['pemerintahan', 'pelayanan', 'bantuan', 'kegiatan', 'darurat'];

function applyFilter(kategori = props.filters.kategori) {
    router.get(
        '/pengumuman',
        {
            q: search.value || undefined,
            kategori: kategori || undefined,
        },
        { preserveState: true, replace: true }
    );
}
</script>

<template>
    <PublicLayout title="Pengumuman Desa">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7">
                <h1 class="text-3xl font-bold text-[#0F172A]">Pengumuman</h1>
                <p class="mt-2 text-base text-[#475569]">Pemberitahuan resmi pemerintah desa terkait pelayanan, bantuan, dan kegiatan.</p>

                <div class="mt-6 flex flex-col md:flex-row gap-3">
                    <form class="flex flex-1 gap-2" @submit.prevent="applyFilter()">
                        <label for="ann-search" class="sr-only">Cari pengumuman</label>
                        <div class="relative flex-1 max-w-sm">
                            <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true" />
                            <input
                                id="ann-search"
                                v-model="search"
                                type="search"
                                placeholder="Cari pengumuman..."
                                class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm"
                            />
                        </div>
                        <button
                            type="submit"
                            class="min-h-[44px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8]"
                        >
                            Cari
                        </button>
                    </form>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                            :class="!filters.kategori ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                            @click="applyFilter('')"
                        >
                            Semua
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                            :class="filters.kategori === cat ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                            @click="applyFilter(cat)"
                        >
                            {{ announcementCategoryLabel(cat) }}
                        </button>
                    </div>
                </div>
            </header>

            <div v-if="announcements.data.length > 0" class="mt-8 space-y-4">
                <article
                    v-for="item in announcements.data"
                    :key="item.id"
                    class="bg-white border border-[#E2E8F0] rounded-xl p-5 sm:p-6"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            :label="announcementCategoryLabel(item.category)"
                            :tone="item.category === 'darurat' ? 'danger' : 'info'"
                        />
                        <span v-if="item.is_pinned" class="inline-flex items-center gap-1 text-xs font-medium text-[#B45309]">
                            <Pin class="w-3.5 h-3.5" aria-hidden="true" />
                            Disematkan
                        </span>
                        <span class="text-xs text-[#475569]">{{ formatDate(item.published_at) }}</span>
                    </div>
                    <h2 class="mt-3 text-xl font-bold text-[#0F172A]">
                        <Link :href="`/pengumuman/${item.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                            {{ item.title }}
                        </Link>
                    </h2>
                    <p class="mt-2 text-sm text-[#475569] line-clamp-3 leading-relaxed">{{ item.content }}</p>
                    <div v-if="item.expires_at" class="mt-3 text-xs text-[#64748B]">
                        Berlaku sampai {{ formatDate(item.expires_at) }}
                    </div>
                </article>
            </div>

            <div v-else class="mt-8">
                <EmptyState
                    title="Belum ada pengumuman"
                    description="Tidak ditemukan pengumuman aktif untuk filter yang dipilih."
                />
            </div>

            <Pagination :links="announcements.links" :from="announcements.from" :to="announcements.to" :total="announcements.total" />
        </div>
    </PublicLayout>
</template>
