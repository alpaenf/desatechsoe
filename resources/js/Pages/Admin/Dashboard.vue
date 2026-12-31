<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ContentChart from '@/Components/ContentChart.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { eventStatusLabel, formatDate, hasPermission, postStatusLabel } from '@/utils/format';
import type { SharedProps } from '@/types';

defineProps<{
    stats: {
        posts_published: number;
        posts_draft: number;
        announcements_active: number;
        events_upcoming: number;
        galleries: number;
        pages: number;
        officials: number;
        institutions: number;
        dusuns: number;
        rws: number;
        rts: number;
        users: number;
    };
    chart: {
        labels: string[];
        posts: number[];
        announcements: number[];
        events: number[];
    };
    upcomingEvents: Array<{
        id: number;
        title: string;
        slug: string;
        start_date: string;
        start_time: string | null;
        location: string;
        status: string;
    }>;
    recentPosts: Array<{
        id: number;
        title: string;
        slug: string;
        status: string;
        published_at: string | null;
        created_at: string;
        category: { id: number; name: string } | null;
    }>;
    recentLogs: Array<{
        id: number;
        action: string;
        description: string;
        created_at: string;
        user: { id: number; name: string } | null;
    }>;
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.tenant);
</script>

<template>
    <AdminLayout
        :title="`Dashboard ${tenant?.name ?? ''}`"
        subtitle="Ringkasan data terverifikasi dari basis data desa Anda saat ini."
    >
        <template #actions>
            <Link
                v-if="hasPermission(user, 'posts.create')"
                href="/admin/posts/create"
                class="min-h-[42px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]"
            >
                Tulis Berita Baru
            </Link>
            <Link
                v-if="hasPermission(user, 'settings.manage')"
                href="/admin/settings"
                class="min-h-[42px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-[#0F172A] text-sm font-medium hover:bg-[#F8FAFC]"
            >
                Pengaturan Desa
            </Link>
        </template>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6" aria-label="Statistik utama desa">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Berita Terbit</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.posts_published }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.posts_draft }} draft tersimpan</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Pengumuman Aktif</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.announcements_active }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.events_upcoming }} agenda aktif</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Perangkat Aktif</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.officials }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.institutions }} lembaga terdaftar</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Wilayah Administrasi</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.dusuns }} Dusun</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.rws }} RW, {{ stats.rts }} RT</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
            <section class="lg:col-span-8 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A]">
                    Berapa banyak publikasi desa yang dibuat dalam 6 bulan terakhir?
                </h2>
                <p class="mt-1 text-xs text-[#475569] mb-5">
                    Perbandingan berita, pengumuman, dan agenda berdasarkan tanggal pencatatan.
                </p>
                <ContentChart
                    :labels="chart.labels"
                    :posts="chart.posts"
                    :announcements="chart.announcements"
                    :events="chart.events"
                />
            </section>

            <section class="lg:col-span-4 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Agenda Terdekat</h2>
                    <Link
                        v-if="hasPermission(user, 'events.view')"
                        href="/admin/events"
                        class="text-xs font-semibold text-[#1D4ED8] hover:underline"
                    >
                        Kelola
                    </Link>
                </div>

                <ul v-if="upcomingEvents.length > 0" class="divide-y divide-[#E2E8F0]">
                    <li v-for="ev in upcomingEvents" :key="ev.id" class="py-3 first:pt-0 last:pb-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-[#475569]">{{ formatDate(ev.start_date) }}</span>
                            <StatusBadge :label="eventStatusLabel(ev.status)" tone="info" />
                        </div>
                        <p class="mt-1 text-sm font-semibold text-[#0F172A]">{{ ev.title }}</p>
                        <p class="text-xs text-[#64748B]">{{ ev.location }}</p>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">
                    Belum ada agenda mendatang. Tambahkan jadwal dari menu Agenda Kegiatan.
                </p>
            </section>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Berita Terbaru</h2>
                    <Link
                        v-if="hasPermission(user, 'posts.view')"
                        href="/admin/posts"
                        class="text-xs font-semibold text-[#1D4ED8] hover:underline"
                    >
                        Semua berita
                    </Link>
                </div>

                <div v-if="recentPosts.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-2.5 pr-3 font-semibold">Judul</th>
                                <th class="py-2.5 px-3 font-semibold">Status</th>
                                <th class="py-2.5 pl-3 font-semibold">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="post in recentPosts" :key="post.id">
                                <td class="py-3 pr-3">
                                    <Link
                                        v-if="hasPermission(user, 'posts.update')"
                                        :href="`/admin/posts/${post.id}/edit`"
                                        class="font-medium text-[#0F172A] hover:text-[#1D4ED8] hover:underline"
                                    >
                                        {{ post.title }}
                                    </Link>
                                    <span v-else class="font-medium text-[#0F172A]">{{ post.title }}</span>
                                    <p v-if="post.category" class="text-xs text-[#64748B]">{{ post.category.name }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    <StatusBadge
                                        :label="postStatusLabel(post.status)"
                                        :tone="post.status === 'published' ? 'success' : post.status === 'scheduled' ? 'warning' : 'neutral'"
                                    />
                                </td>
                                <td class="py-3 pl-3 text-xs text-[#475569] whitespace-nowrap">
                                    {{ formatDate(post.published_at || post.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-sm text-[#475569]">Belum ada berita tercatat.</p>
            </section>

            <section v-if="hasPermission(user, 'audit_logs.view')" class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Aktivitas Audit Terbaru</h2>
                    <Link href="/admin/audit-logs" class="text-xs font-semibold text-[#1D4ED8] hover:underline">
                        Selengkapnya
                    </Link>
                </div>

                <ul v-if="recentLogs.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="log in recentLogs" :key="log.id" class="py-2.5 first:pt-0 last:pb-0">
                        <p class="text-[#0F172A]">{{ log.description }}</p>
                        <p class="text-xs text-[#64748B] mt-0.5">
                            {{ log.user?.name || 'Sistem' }} · {{ formatDate(log.created_at, true) }}
                        </p>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada catatan audit log.</p>
            </section>
        </div>
    </AdminLayout>
</template>
