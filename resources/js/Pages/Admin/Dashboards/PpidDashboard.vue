<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { announcementCategoryLabel, formatDate } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    announcements: Array<{ id: number; title: string; category: string; status: string; is_pinned: boolean; published_at: string | null }>;
    pages: Array<{ id: number; title: string; slug: string; is_published: boolean; show_in_menu: boolean; updated_at: string }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Petugas PPID" subtitle="Kelola keterbukaan informasi publik, pengumuman resmi, maklumat, dan halaman SOP layanan.">
        <template #actions>
            <Link href="/admin/announcements" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Kelola Pengumuman
            </Link>
            <Link href="/admin/pages" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Halaman Informasi
            </Link>
        </template>

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Pengumuman Publik Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.announcements_active }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Halaman Informasi Terbit</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.pages_published }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Draft Halaman</p>
                <p class="mt-1.5 text-2xl font-bold text-[#B45309]">{{ stats.pages_draft }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Pengumuman Resmi Terbaru</h2>
                <ul v-if="announcements.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="item in announcements" :key="item.id" class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-[#0F172A] truncate">{{ item.title }}</p>
                            <p class="text-xs text-[#64748B]">{{ announcementCategoryLabel(item.category) }} · {{ formatDate(item.published_at) }}</p>
                        </div>
                        <StatusBadge :label="item.status === 'published' ? 'Terbit' : 'Draft'" :tone="item.status === 'published' ? 'success' : 'neutral'" />
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada pengumuman.</p>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Halaman Informasi & SOP</h2>
                <ul v-if="pages.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="p in pages" :key="p.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-[#0F172A]">{{ p.title }}</p>
                            <p class="text-xs text-[#64748B]">/halaman/{{ p.slug }}</p>
                        </div>
                        <StatusBadge :label="p.is_published ? 'Terbit' : 'Draft'" :tone="p.is_published ? 'success' : 'neutral'" />
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada halaman informasi publik.</p>
            </section>
        </div>
    </AdminLayout>
</template>
