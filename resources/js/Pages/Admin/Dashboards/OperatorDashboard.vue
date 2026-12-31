<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, letterStatusLabel, letterStatusTone, mutationTypeLabel } from '@/utils/format';

defineProps<{
    stats: Record<string, number>;
    pendingLetters: Array<{ id: number; ticket_number: string; applicant_name: string; status: string; created_at: string; letter_type?: { name: string } | null }>;
    recentMutations: Array<{ id: number; registration_number: string; mutation_type: string; resident_name_snapshot: string; event_date: string; verification_status: string }>;
}>();
</script>

<template>
    <AdminLayout title="Dashboard Operator Desa" subtitle="Fokus pada verifikasi surat warga, input data penduduk, KK, dan pencatatan mutasi.">
        <template #actions>
            <Link href="/admin/residents" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Kelola Data Penduduk
            </Link>
            <Link href="/admin/family-cards" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Kartu Keluarga
            </Link>
        </template>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Permohonan Baru</p>
                <p class="mt-1.5 text-2xl font-bold text-[#173B70]">{{ stats.submitted }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.need_revision }} perlu revisi</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Sedang Diproses</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.under_review }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.letter_types }} jenis layanan aktif</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Penduduk Tercatat</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.residents_active }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.residents_male }} L · {{ stats.residents_female }} P</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Kartu Keluarga</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ stats.family_cards }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ stats.mutations_pending }} mutasi menunggu</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Antrian Layanan Surat</h2>
                    <Link href="/admin/letters" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Buka semua</Link>
                </div>
                <div v-if="pendingLetters.length > 0" class="divide-y divide-[#E2E8F0]">
                    <div v-for="item in pendingLetters" :key="item.id" class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <Link :href="`/admin/letters/${item.id}`" class="text-sm font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">
                                {{ item.applicant_name }}
                            </Link>
                            <p class="text-xs text-[#64748B] truncate">{{ item.letter_type?.name }} · {{ formatDate(item.created_at) }}</p>
                        </div>
                        <StatusBadge :label="letterStatusLabel(item.status)" :tone="letterStatusTone(item.status)" />
                    </div>
                </div>
                <p v-else class="text-sm text-[#475569]">Belum ada permohonan surat baru yang perlu diproses.</p>
            </section>

            <section class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Mutasi Penduduk Terbaru</h2>
                    <Link href="/admin/mutations" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Catat mutasi</Link>
                </div>
                <ul v-if="recentMutations.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="m in recentMutations" :key="m.id" class="py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-medium text-[#0F172A] truncate">{{ m.resident_name_snapshot }}</p>
                            <p class="text-xs text-[#64748B]">{{ mutationTypeLabel(m.mutation_type) }} · {{ formatDate(m.event_date) }}</p>
                        </div>
                        <StatusBadge :label="m.verification_status === 'terverifikasi' ? 'Sah' : 'Tercatat'" :tone="m.verification_status === 'terverifikasi' ? 'success' : 'warning'" />
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada mutasi penduduk tercatat.</p>
            </section>
        </div>
    </AdminLayout>
</template>
