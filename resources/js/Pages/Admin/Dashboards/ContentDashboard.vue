<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ContentChart from '@/Components/ContentChart.vue';
import { formatDate } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    chart: { labels: string[]; posts: number[]; announcements: number[]; events: number[] };
    draftPosts: Array<{ id: number; title: string; created_at: string; category: { name: string } | null }>;
    topPosts: Array<{ id: number; title: string; slug: string; views_count: number; published_at: string | null }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Redaksi & Konten" subtitle="Kelola draft artikel, publikasi berita, pengumuman, agenda, dan album dokumentasi.">
        <template #actions>
            <Link href="/admin/posts/create" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Tulis Berita Baru
            </Link>
            <Link href="/admin/galleries" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Kelola Galeri
            </Link>
        </template>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Berita Terbit</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.posts_published }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Draft Belum Terbit</p>
                <p class="mt-1.5 text-2xl font-bold text-[#B45309]">{{ stats.posts_draft }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Pengumuman & Agenda</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.announcements_active }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.events_upcoming }} agenda aktif</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Album Galeri</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.galleries }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.pages }} halaman statis</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-1">Tren publikasi 6 bulan terakhir</h2>
                <p class="text-xs text-[#475569] mb-4">Jumlah berita, pengumuman, dan agenda per bulan.</p>
                <ContentChart :labels="chart.labels" :posts="chart.posts" :announcements="chart.announcements" :events="chart.events" />
            </section>

            <section class="lg:col-span-5 space-y-6">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Draft Perlu Diselesaikan</h2>
                    <ul v-if="draftPosts.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="post in draftPosts" :key="post.id" class="py-2.5">
                            <Link :href="`/admin/posts/${post.id}/edit`" class="font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">
                                {{ post.title }}
                            </Link>
                            <p class="text-xs text-[#64748B]">{{ post.category?.name || 'Tanpa kategori' }} · {{ formatDate(post.created_at) }}</p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Tidak ada draft berita tertunda.</p>
                </div>

                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Artikel Paling Dibaca</h2>
                    <ul v-if="topPosts.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="post in topPosts" :key="post.id" class="py-2.5 flex items-center justify-between gap-3">
                            <a :href="`/berita/${post.slug}`" target="_blank" rel="noopener noreferrer" class="font-medium text-[#0F172A] hover:text-[#1D4ED8] truncate">
                                {{ post.title }}
                            </a>
                            <span class="text-xs font-semibold text-[#475569] shrink-0">{{ post.views_count }} views</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada artikel terbit.</p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
