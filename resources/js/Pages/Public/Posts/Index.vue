<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import NewsThumbnail from '@/Components/NewsThumbnail.vue';
import { formatDate } from '@/utils/format';
import type { Paginated, Post, PostCategory } from '@/types';

const props = defineProps<{
    posts: Paginated<Post>;
    categories: PostCategory[];
    filters: {
        q: string;
        kategori: string;
    };
}>();

const search = ref(props.filters.q);

function applyFilter(kategori = props.filters.kategori) {
    router.get(
        '/berita',
        {
            q: search.value || undefined,
            kategori: kategori || undefined,
        },
        { preserveState: true, replace: true }
    );
}
</script>

<template>
    <PublicLayout title="Berita Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7">
                <h1 class="text-3xl font-bold text-[#0F172A]">Berita Desa</h1>
                <p class="mt-2 text-base text-[#475569]">Kabar resmi, kegiatan masyarakat, dan pembaruan informasi desa.</p>

                <div class="mt-6 flex flex-col md:flex-row md:items-center gap-3">
                    <form class="flex flex-1 gap-2" @submit.prevent="applyFilter()">
                        <label for="news-search" class="sr-only">Cari berita</label>
                        <div class="relative flex-1 max-w-md">
                            <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true" />
                            <input
                                id="news-search"
                                v-model="search"
                                type="search"
                                placeholder="Cari judul atau isi berita..."
                                class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm text-[#0F172A]"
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
                            class="min-h-[40px] px-3 rounded-lg text-sm font-medium border transition-colors"
                            :class="
                                !filters.kategori
                                    ? 'bg-[#173B70] text-white border-[#173B70]'
                                    : 'bg-white text-[#334155] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                            "
                            @click="applyFilter('')"
                        >
                            Semua
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat.id"
                            type="button"
                            class="min-h-[40px] px-3 rounded-lg text-sm font-medium border transition-colors"
                            :class="
                                filters.kategori === cat.slug
                                    ? 'bg-[#173B70] text-white border-[#173B70]'
                                    : 'bg-white text-[#334155] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                            "
                            @click="applyFilter(cat.slug)"
                        >
                            {{ cat.name }} ({{ cat.posts_count ?? 0 }})
                        </button>
                    </div>
                </div>
            </header>

            <div v-if="posts.data.length > 0" class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <article
                    v-for="post in posts.data"
                    :key="post.id"
                    class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col"
                >
                    <Link :href="`/berita/${post.slug}`" class="block">
                        <NewsThumbnail
                            :src="post.thumbnail_url"
                            :alt="post.title"
                            aspect-class="aspect-[16/10]"
                        />
                    </Link>
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#475569]">
                            <StatusBadge v-if="post.category" :label="post.category.name" tone="info" />
                            <span>{{ formatDate(post.published_at) }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-[#0F172A] leading-snug">
                            <Link :href="`/berita/${post.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                                {{ post.title }}
                            </Link>
                        </h2>
                        <p v-if="post.excerpt" class="mt-2 text-sm text-[#475569] line-clamp-3 leading-relaxed">
                            {{ post.excerpt }}
                        </p>
                        <div class="mt-auto pt-4">
                            <Link :href="`/berita/${post.slug}`" class="text-sm font-semibold text-[#1D4ED8] hover:underline">
                                Baca selengkapnya
                            </Link>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="mt-8">
                <EmptyState
                    title="Tidak ada berita yang sesuai"
                    description="Coba ubah kata kunci pencarian atau pilih kategori lain."
                >
                    <template v-if="filters.q || filters.kategori" #action>
                        <Link
                            href="/berita"
                            class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                        >
                            Reset filter
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <Pagination :links="posts.links" :from="posts.from" :to="posts.to" :total="posts.total" />
        </div>
    </PublicLayout>
</template>
