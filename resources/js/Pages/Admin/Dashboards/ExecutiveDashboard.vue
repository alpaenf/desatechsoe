<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ContentChart from '@/Components/ContentChart.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, letterStatusLabel, letterStatusTone } from '@/utils/format';

defineProps<{
    role: string;
    stats: Record<string, number>;
    chart: { labels: string[]; posts: number[]; announcements: number[]; events: number[] };
    pendingLetters: Array<{ id: number; ticket_number: string; applicant_name: string; status: string; purpose: string; created_at: string; letter_type?: { name: string } | null }>;
    upcomingEvents: Array<{ id: number; title: string; start_date: string; location: string; status: string }>;
    recentLogs: Array<{ id: number; action: string; description: string; created_at: string; user: { name: string } | null }>;
}>();
</script>

<template>
    <AdminLayout
        :title="role === 'kepala_desa' ? 'Dashboard Kepala Desa' : 'Dashboard Administrator'"
        subtitle="Pantau kondisi desa, permohonan surat yang menunggu persetujuan, kependudukan, dan aktivitas sistem."
    >
        <template #actions>
            <Link href="/admin/letters" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Tinjau Surat ({{ stats.letters_awaiting_kades }})
            </Link>
            <Link href="/admin/population/stats" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                Statistik Penduduk
            </Link>
        </template>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Penduduk Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.residents_active }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.family_cards }} Kartu Keluarga</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Surat Menunggu Persetujuan</p>
                <p class="mt-1.5 text-2xl font-bold text-[#173B70]">{{ stats.letters_awaiting_kades }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.letters_completed }} selesai diterbitkan</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Perangkat & Lembaga</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.officials }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.institutions }} lembaga · {{ stats.dusuns }} dusun</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Publikasi Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.posts_published }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.announcements_active }} pengumuman · {{ stats.events_upcoming }} agenda</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Permohonan Surat Menunggu Tindak Lanjut</h2>
                    <Link href="/admin/letters" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Kelola semua</Link>
                </div>
                <div v-if="pendingLetters.length > 0" class="divide-y divide-[#E2E8F0]">
                    <div v-for="item in pendingLetters" :key="item.id" class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <Link :href="`/admin/letters/${item.id}`" class="text-sm font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">
                                {{ item.applicant_name }}
                            </Link>
                            <p class="text-xs text-[#64748B] truncate">{{ item.letter_type?.name }} · {{ item.ticket_number }}</p>
                        </div>
                        <StatusBadge :label="letterStatusLabel(item.status)" :tone="letterStatusTone(item.status)" />
                    </div>
                </div>
                <p v-else class="text-sm text-[#475569]">Tidak ada permohonan surat yang tertunda.</p>
            </section>

            <section class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Aktivitas Audit Terbaru</h2>
                    <Link href="/admin/audit-logs" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Selengkapnya</Link>
                </div>
                <ul v-if="recentLogs.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="log in recentLogs" :key="log.id" class="py-2.5 first:pt-0 last:pb-0">
                        <p class="text-[#0F172A]">{{ log.description }}</p>
                        <p class="text-xs text-[#64748B] mt-0.5">{{ log.user?.name || 'Sistem' }} · {{ formatDate(log.created_at, true) }}</p>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada aktivitas tercatat.</p>
            </section>
        </div>

        <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
            <h2 class="text-base font-bold text-[#0F172A] mb-1">Publikasi desa 6 bulan terakhir</h2>
            <p class="text-xs text-[#475569] mb-4">Perbandingan berita, pengumuman, dan agenda kegiatan.</p>
            <ContentChart :labels="chart.labels" :posts="chart.posts" :announcements="chart.announcements" :events="chart.events" />
        </section>
    </AdminLayout>
</template>
