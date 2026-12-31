<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDate } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    dusuns: Array<{ id: number; name: string; head_name: string | null; rws_count: number; residents_count: number }>;
    upcomingEvents: Array<{ id: number; title: string; start_date: string; location: string }>;
    announcements: Array<{ id: number; title: string; slug: string; category: string; published_at: string | null }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Kepala Dusun" subtitle="Pantau pembagian wilayah dusun, jumlah penduduk per wilayah, agenda, dan pengumuman.">
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Dusun</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.dusuns }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">RW / RT</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.rws }} / {{ stats.rts }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Penduduk Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.residents_active }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Agenda Mendatang</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.events_upcoming }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-6 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Ringkasan Per Dusun</h2>
                    <Link href="/admin/wilayah" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Lihat detail</Link>
                </div>
                <ul class="divide-y divide-[#E2E8F0]">
                    <li v-for="d in dusuns" :key="d.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-[#0F172A]">{{ d.name }}</p>
                            <p class="text-xs text-[#64748B]">{{ d.rws_count }} RW</p>
                        </div>
                        <span class="text-sm font-semibold text-[#173B70]">{{ d.residents_count }} jiwa</span>
                    </li>
                </ul>
            </section>

            <section class="lg:col-span-6 space-y-6">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Agenda Kegiatan</h2>
                    <ul v-if="upcomingEvents.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="ev in upcomingEvents" :key="ev.id" class="py-2.5">
                            <p class="font-semibold text-[#0F172A]">{{ ev.title }}</p>
                            <p class="text-xs text-[#64748B]">{{ formatDate(ev.start_date) }} · {{ ev.location }}</p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada agenda kegiatan.</p>
                </div>

                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Pengumuman Terbaru</h2>
                    <ul v-if="announcements.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="a in announcements" :key="a.id" class="py-2.5">
                            <p class="font-medium text-[#0F172A]">{{ a.title }}</p>
                            <p class="text-xs text-[#64748B]">{{ formatDate(a.published_at) }}</p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada pengumuman aktif.</p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
