<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import type { Paginated } from '@/types';

const props = defineProps<{
    documents: Paginated<{
        id: number;
        type: string;
        number: string;
        year: number;
        title: string;
        summary: string | null;
        status: string;
        file_url: string | null;
    }>;
    years: number[];
    filters: { q: string; jenis: string; tahun: string };
}>();

const search = ref(props.filters.q);
const jenis = ref(props.filters.jenis);
const tahun = ref(props.filters.tahun);

function typeLabel(t: string): string {
    return ({ perdes: 'Peraturan Desa', perkades: 'Peraturan Kepala Desa', sk_kades: 'Keputusan Kepala Desa' } as Record<string, string>)[t] ?? t;
}

function applyFilter() {
    router.get('/jdih', { q: search.value || undefined, jenis: jenis.value || undefined, tahun: tahun.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="JDIH Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">JDIH Desa</h1>
                <p class="mt-2 text-base text-[#475569]">Arsip Peraturan Desa (Perdes), Peraturan Kepala Desa (Perkades), dan Keputusan Kepala Desa.</p>

                <form class="mt-6 grid grid-cols-1 sm:grid-cols-12 gap-3" @submit.prevent="applyFilter">
                    <input v-model="search" type="search" placeholder="Cari nomor atau tentang peraturan..." aria-label="Cari produk hukum" class="sm:col-span-5 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                    <select v-model="jenis" aria-label="Filter jenis peraturan" class="sm:col-span-3 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                        <option value="">Semua Jenis</option>
                        <option value="perdes">Peraturan Desa</option>
                        <option value="perkades">Peraturan Kepala Desa</option>
                        <option value="sk_kades">Keputusan Kepala Desa</option>
                    </select>
                    <select v-model="tahun" aria-label="Filter tahun" class="sm:col-span-2 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                        <option value="">Semua Tahun</option>
                        <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
                    </select>
                    <button type="submit" class="sm:col-span-2 min-h-[42px] rounded-lg bg-[#173B70] text-white text-sm font-semibold">Cari</button>
                </form>
            </header>

            <div v-if="documents.data.length > 0" class="mt-6 divide-y divide-[#E2E8F0] border-b border-[#E2E8F0] bg-white">
                <article v-for="doc in documents.data" :key="doc.id" class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <StatusBadge :label="typeLabel(doc.type)" tone="info" />
                            <StatusBadge :label="doc.status === 'berlaku' ? 'Berlaku' : 'Dicabut'" :tone="doc.status === 'berlaku' ? 'success' : 'danger'" />
                            <span class="text-xs text-[#475569]">No. {{ doc.number }} Tahun {{ doc.year }}</span>
                        </div>
                        <h2 class="text-base font-bold text-[#0F172A]">{{ doc.title }}</h2>
                        <p v-if="doc.summary" class="text-sm text-[#475569] mt-1">{{ doc.summary }}</p>
                    </div>
                    <a v-if="doc.file_url" :href="doc.file_url" target="_blank" rel="noopener noreferrer" class="min-h-[38px] px-4 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] text-sm font-medium text-[#173B70] hover:bg-[#F8FAFC] shrink-0">
                        <Download class="w-4 h-4" aria-hidden="true" /> PDF
                    </a>
                </article>
            </div>
            <EmptyState v-else class="mt-8" title="Belum ada produk hukum" description="Dokumen Perdes, Perkades, atau SK Kades yang dipublikasikan akan tampil di halaman ini." />
            <Pagination :links="documents.links" :from="documents.from" :to="documents.to" :total="documents.total" />
        </div>
    </PublicLayout>
</template>
