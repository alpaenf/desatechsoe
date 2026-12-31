<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, postStatusLabel } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    recentPosts: Array<{ id: number; title: string; status: string; created_at: string }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Admin BUMDes" subtitle="Kelola publikasi kegiatan dan kabar unit usaha BUMDes di portal desa.">
        <template #actions>
            <Link href="/admin/posts/create" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Tulis Kabar BUMDes
            </Link>
        </template>

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Tulisan Saya</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.my_posts }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Total Berita Terbit</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.posts_published }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Draft Tersimpan</p>
                <p class="mt-1.5 text-2xl font-bold text-[#B45309]">{{ stats.posts_draft }}</p>
            </div>
        </section>

        <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
            <h2 class="text-base font-bold text-[#0F172A] mb-3">Publikasi yang Anda Tulis</h2>
            <ul v-if="recentPosts.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                <li v-for="post in recentPosts" :key="post.id" class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-[#0F172A]">{{ post.title }}</p>
                        <p class="text-xs text-[#64748B]">{{ formatDate(post.created_at) }}</p>
                    </div>
                    <StatusBadge :label="postStatusLabel(post.status)" :tone="post.status === 'published' ? 'success' : 'neutral'" />
                </li>
            </ul>
            <p v-else class="text-sm text-[#475569]">
                Belum ada artikel yang Anda buat. Klik "Tulis Kabar BUMDes" untuk memublikasikan informasi kegiatan.
            </p>
        </section>
    </AdminLayout>
</template>
