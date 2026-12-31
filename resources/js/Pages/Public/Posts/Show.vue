<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Eye } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import NewsThumbnail from '@/Components/NewsThumbnail.vue';
import { formatDate } from '@/utils/format';
import type { Post } from '@/types';

defineProps<{
    post: Post;
    relatedPosts: Post[];
}>();
</script>

<template>
    <PublicLayout :title="post.meta_title || post.title" :description="post.meta_description || post.excerpt || undefined">
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <Link
                href="/berita"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-[#475569] hover:text-[#0F172A]"
            >
                <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                <span>Kembali ke daftar berita</span>
            </Link>

            <header class="mt-6">
                <div class="flex flex-wrap items-center gap-3 text-sm text-[#475569]">
                    <StatusBadge v-if="post.category" :label="post.category.name" tone="info" />
                    <span>{{ formatDate(post.published_at, true) }}</span>
                    <span class="inline-flex items-center gap-1">
                        <Eye class="w-4 h-4" aria-hidden="true" />
                        <span>{{ post.views_count }} kali dibaca</span>
                    </span>
                </div>
                <h1 class="mt-4 text-2xl sm:text-4xl font-bold text-[#0F172A] leading-tight">
                    {{ post.title }}
                </h1>
                <p v-if="post.author" class="mt-3 text-sm text-[#475569]">Oleh {{ post.author.name }}</p>
            </header>

            <div v-if="post.thumbnail_url" class="mt-7 rounded-xl overflow-hidden border border-[#E2E8F0] bg-[#F1F5F9]">
                <img
                    :src="post.thumbnail_url"
                    :alt="post.title"
                    width="1200"
                    height="675"
                    fetchpriority="high"
                    class="w-full h-auto object-cover"
                />
            </div>

            <div class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8">
                <p v-if="post.excerpt" class="text-base font-medium text-[#0F172A] pb-5 mb-5 border-b border-[#E2E8F0] leading-relaxed">
                    {{ post.excerpt }}
                </p>
                <div class="text-base text-[#334155] leading-relaxed whitespace-pre-line">
                    {{ post.content }}
                </div>
            </div>

            <section v-if="relatedPosts.length > 0" class="mt-12 pt-8 border-t border-[#E2E8F0]">
                <h2 class="text-xl font-bold text-[#0F172A] mb-5">Berita Terkait</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <Link
                        v-for="item in relatedPosts"
                        :key="item.id"
                        :href="`/berita/${item.slug}`"
                        class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden hover:border-[#2563EB] transition-colors flex flex-col"
                    >
                        <NewsThumbnail
                            :src="item.thumbnail_url"
                            :alt="item.title"
                            aspect-class="aspect-[16/9]"
                            compact
                        />
                        <div class="p-4">
                            <p class="text-xs text-[#475569]">{{ formatDate(item.published_at) }}</p>
                            <p class="mt-1.5 text-sm font-bold text-[#0F172A] leading-snug">{{ item.title }}</p>
                        </div>
                    </Link>
                </div>
            </section>
        </article>
    </PublicLayout>
</template>
