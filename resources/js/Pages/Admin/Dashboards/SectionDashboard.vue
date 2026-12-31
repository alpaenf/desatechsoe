<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, letterStatusLabel, letterStatusTone } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    pendingLetters: Array<{ id: number; ticket_number: string; applicant_name: string; status: string; letter_type?: { name: string } | null }>;
    upcomingEvents: Array<{ id: number; title: string; start_date: string; location: string }>;
    recentPosts: Array<{ id: number; title: string; status: string; created_at: string }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Kasi / Kaur" subtitle="Pemantauan pelayanan bidang, surat warga, agenda, dan publikasi kegiatan.">
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Surat Masuk</p>
                <p class="mt-1.5 text-2xl font-bold text-[#173B70]">{{ stats.letters_submitted }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Surat Diproses</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.letters_under_review }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Surat Selesai</p>
                <p class="mt-1.5 text-2xl font-bold text-[#15803D]">{{ stats.letters_completed }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Agenda Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.events_upcoming }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Pelayanan Surat Bidang</h2>
                    <Link href="/admin/letters" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Proses surat</Link>
                </div>
                <div v-if="pendingLetters.length > 0" class="divide-y divide-[#E2E8F0]">
                    <div v-for="item in pendingLetters" :key="item.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <Link :href="`/admin/letters/${item.id}`" class="text-sm font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">{{ item.applicant_name }}</Link>
                            <p class="text-xs text-[#64748B]">{{ item.letter_type?.name }} · {{ item.ticket_number }}</p>
                        </div>
                        <StatusBadge :label="letterStatusLabel(item.status)" :tone="letterStatusTone(item.status)" />
                    </div>
                </div>
                <p v-else class="text-sm text-[#475569]">Tidak ada permohonan surat tertunda.</p>
            </section>

            <section class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Agenda Kegiatan</h2>
                <ul v-if="upcomingEvents.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="ev in upcomingEvents" :key="ev.id" class="py-2.5">
                        <p class="font-semibold text-[#0F172A]">{{ ev.title }}</p>
                        <p class="text-xs text-[#64748B]">{{ formatDate(ev.start_date) }} · {{ ev.location }}</p>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada agenda terjadwal.</p>
            </section>
        </div>
    </AdminLayout>
</template>
