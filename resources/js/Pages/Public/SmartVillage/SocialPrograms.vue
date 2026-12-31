<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import type { Paginated } from '@/types';

defineProps<{
    programs: Paginated<{
        id: number;
        kind: 'bantuan' | 'csr' | 'sosial';
        title: string;
        source: string | null;
        period: string | null;
        target_criteria: string | null;
        location: string | null;
        assistance_value: string | number | null;
        status: string;
        document_url: string | null;
        notes: string | null;
    }>;
    filters: { jenis: string };
}>();

function kindLabel(k: string): string {
    return ({ bantuan: 'Program Bantuan', csr: 'CSR', sosial: 'Kegiatan Sosial' } as Record<string, string>)[k] ?? k;
}

function statusLabel(s: string): string {
    return ({ planned: 'Direncanakan', ongoing: 'Berjalan', completed: 'Selesai' } as Record<string, string>)[s] ?? s;
}

function rupiah(val: number | string | null): string {
    if (val === null || val === undefined) return '';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val));
}

function filterKind(jenis: string) {
    router.get('/program-sosial', { jenis: jenis || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Program Sosial & CSR">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Program Sosial & CSR</h1>
                    <p class="mt-2 text-base text-[#475569]">Informasi umum program bantuan, penyaluran CSR, dan kegiatan sosial masyarakat desa.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button v-for="k in ['', 'bantuan', 'csr', 'sosial']" :key="k || 'all'" type="button" class="min-h-[38px] px-3 rounded-lg text-sm font-medium border" :class="filters.jenis === k ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'" @click="filterKind(k)">
                        {{ k ? kindLabel(k) : 'Semua' }}
                    </button>
                </div>
            </header>

            <div v-if="programs.data.length > 0" class="space-y-4">
                <article v-for="prog in programs.data" :key="prog.id" class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :label="kindLabel(prog.kind)" tone="info" />
                            <StatusBadge :label="statusLabel(prog.status)" :tone="prog.status === 'completed' ? 'success' : 'warning'" />
                        </div>
                        <span v-if="prog.assistance_value !== null" class="text-sm font-bold text-[#173B70]">{{ rupiah(prog.assistance_value) }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ prog.title }}</h2>
                    <p class="text-sm text-[#475569]">
                        <span v-if="prog.source">Sumber: {{ prog.source }}</span>
                        <span v-if="prog.period"> · Periode: {{ prog.period }}</span>
                        <span v-if="prog.location"> · Lokasi: {{ prog.location }}</span>
                    </p>
                    <p v-if="prog.target_criteria" class="text-sm text-[#334155]"><span class="font-semibold">Kriteria:</span> {{ prog.target_criteria }}</p>
                    <p v-if="prog.notes" class="text-xs text-[#64748B]">{{ prog.notes }}</p>
                    <a v-if="prog.document_url" :href="prog.document_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1D4ED8] hover:underline pt-1">
                        <Download class="w-4 h-4" aria-hidden="true" /> Unduh Dokumen Pendukung
                    </a>
                </article>
            </div>
            <EmptyState v-else title="Belum ada program sosial atau CSR" description="Informasi program bantuan dan CSR yang dipublikasikan akan tampil di sini." />

            <p class="text-xs text-[#64748B]">
                Sesuai prinsip perlindungan data pribadi, data individu penerima bantuan sosial tidak ditampilkan pada halaman publik.
            </p>
            <Pagination :links="programs.links" :from="programs.from" :to="programs.to" :total="programs.total" />
        </div>
    </PublicLayout>
</template>
