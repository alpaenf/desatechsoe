<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, letterStatusLabel, letterStatusTone } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    pendingLetters: Array<{ id: number; ticket_number: string; applicant_name: string; status: string; letter_type?: { name: string } | null }>;
    upcomingEvents: Array<{ id: number; title: string; start_date: string; location: string }>;
    recentLogs: Array<{ id: number; description: string; created_at: string; user: { name: string } | null }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Sekretaris Desa" subtitle="Koordinasi administrasi pemerintahan, persuratan, agenda, dan mutasi warga.">
        <template #actions>
            <Link href="/admin/letters" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Kelola Persuratan
            </Link>
            <Link href="/admin/mutations" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Mutasi Penduduk
            </Link>
        </template>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Surat Masuk</p>
                <p class="mt-1.5 text-2xl font-bold text-[#173B70]">{{ stats.submitted }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.under_review }} sedang diproses</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Mutasi Belum Verifikasi</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.mutations_pending }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Perangkat & Lembaga</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.officials }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.institutions }} lembaga aktif</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Agenda Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.events_upcoming }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-4">Antrian Verifikasi Persuratan</h2>
                <div v-if="pendingLetters.length > 0" class="divide-y divide-[#E2E8F0]">
                    <div v-for="item in pendingLetters" :key="item.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <Link :href="`/admin/letters/${item.id}`" class="text-sm font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">
                                {{ item.applicant_name }}
                            </Link>
                            <p class="text-xs text-[#64748B]">{{ item.letter_type?.name }} · {{ item.ticket_number }}</p>
                        </div>
                        <StatusBadge :label="letterStatusLabel(item.status)" :tone="letterStatusTone(item.status)" />
                    </div>
                </div>
                <p v-else class="text-sm text-[#475569]">Semua permohonan surat sudah ditindaklanjuti.</p>
            </section>

            <section class="lg:col-span-5 space-y-6">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Agenda Terdekat</h2>
                    <ul v-if="upcomingEvents.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="ev in upcomingEvents" :key="ev.id" class="py-2.5 first:pt-0 last:pb-0">
                            <p class="font-semibold text-[#0F172A]">{{ ev.title }}</p>
                            <p class="text-xs text-[#64748B]">{{ formatDate(ev.start_date) }} · {{ ev.location }}</p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada agenda terjadwal.</p>
                </div>

                <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Log Administrasi</h2>
                    <ul v-if="recentLogs.length > 0" class="divide-y divide-[#E2E8F0] text-xs">
                        <li v-for="log in recentLogs" :key="log.id" class="py-2 first:pt-0 last:pb-0">
                            <p class="text-[#0F172A]">{{ log.description }}</p>
                            <p class="text-[#64748B] mt-0.5">{{ log.user?.name || 'Sistem' }} · {{ formatDate(log.created_at, true) }}</p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada catatan log.</p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
