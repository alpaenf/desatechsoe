<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import type { Paginated } from '@/types';

interface ProjectItem {
    id: number;
    plan_type: string;
    title: string;
    sector: string;
    fiscal_year: number;
    location: string | null;
    budget_amount: string | number;
    funding_source: string | null;
    progress_percent: number;
    status: string;
    dusun?: { id: number; name: string } | null;
    photo_before_url: string | null;
    photo_process_url: string | null;
    photo_after_url: string | null;
}

const props = defineProps<{
    projects: Paginated<ProjectItem>;
    years: number[];
    summary: {
        total_projects: number;
        total_budget: number;
        completed: number;
        avg_progress: number;
    };
    filters: { tahun: string; status: string };
}>();

const yearFilter = ref(props.filters.tahun);
const statusFilter = ref(props.filters.status);

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
}

function statusLabel(s: string): string {
    return ({ planned: 'Direncanakan', ongoing: 'Berjalan', completed: 'Selesai', cancelled: 'Dibatalkan' } as Record<string, string>)[s] ?? s;
}

function statusTone(s: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (s === 'completed') return 'success';
    if (s === 'ongoing') return 'info';
    if (s === 'cancelled') return 'danger';
    return 'warning';
}

function applyFilter() {
    router.get('/pembangunan', { tahun: yearFilter.value || undefined, status: statusFilter.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Pembangunan Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-8">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Pembangunan Desa</h1>
                    <p class="mt-2 text-base text-[#475569]">Monitoring perencanaan (RPJMDes/RKPDes), anggaran, dan progres fisik pembangunan desa.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="yearFilter" aria-label="Filter tahun anggaran" class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                        <option value="">Semua Tahun</option>
                        <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
                    </select>
                    <select v-model="statusFilter" aria-label="Filter status pembangunan" class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                        <option value="">Semua Status</option>
                        <option value="planned">Direncanakan</option>
                        <option value="ongoing">Berjalan</option>
                        <option value="completed">Selesai</option>
                    </select>
                </div>
            </header>

            <section v-if="summary.total_projects > 0" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <p class="text-xs font-medium text-[#475569]">Total Kegiatan</p>
                    <p class="mt-1 text-2xl font-bold text-[#0F172A]">{{ summary.total_projects }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <p class="text-xs font-medium text-[#475569]">Total Anggaran</p>
                    <p class="mt-1 text-lg font-bold text-[#173B70]">{{ rupiah(summary.total_budget) }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <p class="text-xs font-medium text-[#475569]">Selesai</p>
                    <p class="mt-1 text-2xl font-bold text-[#15803D]">{{ summary.completed }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <p class="text-xs font-medium text-[#475569]">Rata-rata Progres</p>
                    <p class="mt-1 text-2xl font-bold text-[#1D4ED8]">{{ summary.avg_progress }}%</p>
                </div>
            </section>

            <div v-if="projects.data.length > 0" class="space-y-4">
                <article v-for="p in projects.data" :key="p.id" class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <StatusBadge :label="statusLabel(p.status)" :tone="statusTone(p.status)" />
                                <span class="text-xs uppercase font-medium text-[#475569]">{{ p.plan_type }} · {{ p.fiscal_year }}</span>
                                <span v-if="p.dusun" class="text-xs text-[#64748B]">{{ p.dusun.name }}</span>
                            </div>
                            <h2 class="text-lg font-bold text-[#0F172A]">{{ p.title }}</h2>
                            <p class="text-sm text-[#475569] mt-0.5">{{ p.sector }}<span v-if="p.location"> · {{ p.location }}</span></p>
                        </div>
                        <div class="text-left sm:text-right shrink-0">
                            <p class="text-base font-bold text-[#173B70]">{{ rupiah(p.budget_amount) }}</p>
                            <p v-if="p.funding_source" class="text-xs text-[#64748B]">{{ p.funding_source }}</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs font-medium text-[#475569] mb-1">
                            <span>Progres Pelaksanaan</span>
                            <span class="text-[#0F172A] font-semibold">{{ p.progress_percent }}%</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-[#E2E8F0] overflow-hidden">
                            <div class="h-full bg-[#2563EB] rounded-full" :style="{ width: `${Math.min(100, Math.max(0, p.progress_percent))}%` }" />
                        </div>
                    </div>

                    <div v-if="p.photo_before_url || p.photo_process_url || p.photo_after_url" class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <figure v-if="p.photo_before_url">
                            <img :src="p.photo_before_url" :alt="`Kondisi sebelum: ${p.title}`" width="400" height="260" loading="lazy" class="w-full aspect-[3/2] object-cover rounded-lg bg-[#F1F5F9]" />
                            <figcaption class="mt-1 text-xs text-[#64748B]">Sebelum</figcaption>
                        </figure>
                        <figure v-if="p.photo_process_url">
                            <img :src="p.photo_process_url" :alt="`Proses pengerjaan: ${p.title}`" width="400" height="260" loading="lazy" class="w-full aspect-[3/2] object-cover rounded-lg bg-[#F1F5F9]" />
                            <figcaption class="mt-1 text-xs text-[#64748B]">Proses</figcaption>
                        </figure>
                        <figure v-if="p.photo_after_url">
                            <img :src="p.photo_after_url" :alt="`Hasil akhir: ${p.title}`" width="400" height="260" loading="lazy" class="w-full aspect-[3/2] object-cover rounded-lg bg-[#F1F5F9]" />
                            <figcaption class="mt-1 text-xs text-[#64748B]">Sesudah</figcaption>
                        </figure>
                    </div>
                </article>
            </div>
            <EmptyState v-else title="Belum ada data pembangunan" description="Data perencanaan dan progres pembangunan desa yang dipublikasikan akan muncul di sini." />
            <Pagination :links="projects.links" :from="projects.from" :to="projects.to" :total="projects.total" />
        </div>
    </PublicLayout>
</template>
