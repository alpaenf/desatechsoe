<script setup lang="ts">
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SimpleBarChart from '@/Components/SimpleBarChart.vue';

interface FinanceYear {
    id: number;
    year: number;
    title: string | null;
    data_source: string;
    is_verified: boolean;
}

interface FinanceItem {
    id: number;
    type: 'pendapatan' | 'belanja' | 'pembiayaan';
    category: string;
    name: string;
    budget_amount: string;
    realization_amount: string;
}

interface FinanceDoc {
    id: number;
    title: string;
    document_type: string;
    original_name: string;
    file_url: string | null;
}

const props = defineProps<{
    years: FinanceYear[];
    selectedYear: FinanceYear | null;
    items: FinanceItem[];
    documents: FinanceDoc[];
    summary: {
        pendapatan_budget: number;
        pendapatan_realization: number;
        belanja_budget: number;
        belanja_realization: number;
        pembiayaan_budget: number;
        pembiayaan_realization: number;
    };
}>();

function rupiah(val: number | string): string {
    const n = Number(val || 0);
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);
}

function pct(real: number | string, budget: number | string): string {
    const b = Number(budget || 0);
    if (b <= 0) return '0%';
    return `${Math.round((Number(real || 0) / b) * 100)}%`;
}

function changeYear(event: Event) {
    const val = (event.target as HTMLSelectElement).value;
    router.get('/transparansi', { tahun: val || undefined }, { preserveState: true });
}

const chartItems = computed(() => [
    { label: 'Anggaran Pendapatan', count: props.summary.pendapatan_budget },
    { label: 'Realisasi Pendapatan', count: props.summary.pendapatan_realization },
    { label: 'Anggaran Belanja', count: props.summary.belanja_budget },
    { label: 'Realisasi Belanja', count: props.summary.belanja_realization },
]);
</script>

<template>
    <PublicLayout title="Transparansi APBDes">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Transparansi APBDes</h1>
                    <p class="mt-2 text-base text-[#475569]">Ringkasan anggaran, realisasi, dan dokumen keuangan yang dipublikasikan pemerintah desa.</p>
                </div>
                <div v-if="years.length > 0" class="flex items-center gap-2">
                    <label for="fy-select" class="text-sm font-medium text-[#475569]">Tahun</label>
                    <select
                        id="fy-select"
                        :value="selectedYear?.year"
                        class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm font-semibold text-[#0F172A]"
                        @change="changeYear"
                    >
                        <option v-for="y in years" :key="y.id" :value="y.year">{{ y.year }}</option>
                    </select>
                </div>
            </header>

            <div v-if="selectedYear" class="mt-8 space-y-8">
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#475569]">
                    <StatusBadge :label="selectedYear.is_verified ? 'Terverifikasi Admin' : 'Belum Diverifikasi'" :tone="selectedYear.is_verified ? 'success' : 'warning'" />
                    <span>Sumber data: {{ selectedYear.data_source }}</span>
                </div>

                <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Pendapatan Desa</p>
                        <p class="mt-1.5 text-xl font-bold text-[#0F172A]">{{ rupiah(summary.pendapatan_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">dari {{ rupiah(summary.pendapatan_budget) }} ({{ pct(summary.pendapatan_realization, summary.pendapatan_budget) }})</p>
                    </div>
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Belanja Desa</p>
                        <p class="mt-1.5 text-xl font-bold text-[#173B70]">{{ rupiah(summary.belanja_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">dari {{ rupiah(summary.belanja_budget) }} ({{ pct(summary.belanja_realization, summary.belanja_budget) }})</p>
                    </div>
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Pembiayaan Desa</p>
                        <p class="mt-1.5 text-xl font-bold text-[#0F172A]">{{ rupiah(summary.pembiayaan_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">dari {{ rupiah(summary.pembiayaan_budget) }} ({{ pct(summary.pembiayaan_realization, summary.pembiayaan_budget) }})</p>
                    </div>
                </section>

                <section v-if="items.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-4">Perbandingan anggaran dan realisasi ({{ selectedYear.year }})</h2>
                    <SimpleBarChart :items="chartItems" color="#173B70" label="Perbandingan Anggaran dan Realisasi" />
                </section>

                <section v-if="items.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Jenis & Bidang</th>
                                    <th class="py-3 px-4 font-semibold">Uraian</th>
                                    <th class="py-3 px-4 font-semibold text-right">Anggaran</th>
                                    <th class="py-3 px-4 font-semibold text-right">Realisasi</th>
                                    <th class="py-3 px-4 font-semibold text-right">Capaian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="item in items" :key="item.id">
                                    <td class="py-3 px-4">
                                        <p class="font-medium capitalize text-[#1D4ED8]">{{ item.type }}</p>
                                        <p class="text-xs text-[#64748B]">{{ item.category }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-[#0F172A]">{{ item.name }}</td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap text-[#334155]">{{ rupiah(item.budget_amount) }}</td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap font-semibold text-[#0F172A]">{{ rupiah(item.realization_amount) }}</td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap text-xs font-semibold text-[#173B70]">{{ pct(item.realization_amount, item.budget_amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section v-if="documents.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Dokumen Keuangan Publik</h2>
                    <ul class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="doc in documents" :key="doc.id" class="py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-[#0F172A]">{{ doc.title }}</p>
                                <p class="text-xs uppercase text-[#64748B]">{{ doc.document_type }}</p>
                            </div>
                            <a v-if="doc.file_url" :href="doc.file_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1D4ED8] hover:underline">
                                <Download class="w-4 h-4" aria-hidden="true" /> Unduh PDF
                            </a>
                        </li>
                    </ul>
                </section>

                <p class="text-xs text-[#64748B]">
                    Modul ini menyajikan informasi transparansi publik yang diinput atau diunggah pemerintah desa, bukan pengganti aplikasi pengelolaan keuangan resmi pemerintah (Siskeudes).
                </p>
            </div>

            <EmptyState v-else class="mt-8" title="Data APBDes belum dipublikasikan" description="Pemerintah desa belum memublikasikan ringkasan anggaran untuk ditampilkan saat ini." />
        </div>
    </PublicLayout>
</template>
