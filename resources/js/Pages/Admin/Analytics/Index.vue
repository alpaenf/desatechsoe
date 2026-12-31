<script setup lang="ts">
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import SimpleBarChart from '@/Components/SimpleBarChart.vue';

const props = defineProps<{
    modules: {
        residents: number;
        family_cards: number;
        letters_total: number;
        complaints_total: number;
        surveys_responses: number;
        surveys_avg: number;
        development_projects: number;
        development_avg_progress: number;
        umkms: number;
        bumdes_units: number;
        tourism_destinations: number;
        tourism_reservations: number;
        library_books: number;
        library_active_loans: number;
        posyandu_activities: number;
    };
    financeSummary: {
        budget: number;
        realization: number;
    };
    lettersByStatus: Record<string, number>;
    complaintsByCategory: Record<string, number>;
}>();

function rupiah(val: number): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
}

const letterItems = computed(() =>
    Object.entries(props.lettersByStatus).map(([label, count]) => ({ label, count }))
);

const complaintItems = computed(() =>
    Object.entries(props.complaintsByCategory).map(([label, count]) => ({ label, count }))
);
</script>

<template>
    <AdminLayout title="Analitik Lanjutan" subtitle="Rekapitulasi riil lintas modul dari database operasional Desa Ciwuni">
        <div class="space-y-6">
            <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Penduduk / KK</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.residents }} / {{ modules.family_cards }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Permohonan Surat</p>
                    <p class="mt-1 text-xl font-bold text-[#173B70]">{{ modules.letters_total }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Pengaduan Warga</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.complaints_total }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Rata-rata Survei</p>
                    <p class="mt-1 text-xl font-bold text-[#15803D]">{{ modules.surveys_responses > 0 ? `${modules.surveys_avg} / 5` : '-' }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Proyek Pembangunan</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.development_projects }} <span class="text-xs font-medium text-[#1D4ED8]">({{ modules.development_avg_progress }}%)</span></p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">UMKM / BUMDes</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.umkms }} / {{ modules.bumdes_units }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Wisata / Reservasi</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.tourism_destinations }} / {{ modules.tourism_reservations }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs text-[#475569]">Buku / Pinjam Aktif</p>
                    <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ modules.library_books }} / {{ modules.library_active_loans }}</p>
                </div>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-semibold text-[#0F172A] mb-3">Ringkasan Kumulatif APBDes yang Diinput</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="rounded-lg bg-[#F8FAFC] p-4 border border-[#E2E8F0]">
                        <p class="text-xs text-[#475569]">Total Anggaran</p>
                        <p class="mt-1 text-xl font-bold text-[#0F172A]">{{ rupiah(financeSummary.budget) }}</p>
                    </div>
                    <div class="rounded-lg bg-[#EFF6FF] p-4 border border-[#BFDBFE]">
                        <p class="text-xs text-[#173B70]">Total Realisasi</p>
                        <p class="mt-1 text-xl font-bold text-[#173B70]">{{ rupiah(financeSummary.realization) }}</p>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-semibold text-[#0F172A] mb-4">Distribusi Status Permohonan Surat</h2>
                    <SimpleBarChart v-if="letterItems.length > 0" :items="letterItems" color="#173B70" label="Status Permohonan Surat" />
                    <p v-else class="text-sm text-[#64748B]">Belum ada data permohonan surat yang tercatat.</p>
                </section>
                <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-semibold text-[#0F172A] mb-4">Distribusi Kategori Pengaduan</h2>
                    <SimpleBarChart v-if="complaintItems.length > 0" :items="complaintItems" color="#2563EB" label="Kategori Pengaduan" />
                    <p v-else class="text-sm text-[#64748B]">Belum ada data pengaduan yang tercatat.</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
