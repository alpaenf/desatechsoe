<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

defineProps<{
    items: Paginated<{
        id: number;
        kind: 'lowongan' | 'pelatihan';
        title: string;
        organizer: string;
        location: string | null;
        requirements: string | null;
        contact_info: string | null;
        quota: number | null;
        deadline: string | null;
        status: 'open' | 'closed';
    }>;
    filters: { jenis: string };
}>();

function filterKind(jenis: string) {
    router.get('/lowongan', { jenis: jenis || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Lowongan Kerja & Pelatihan">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Lowongan Kerja & Pelatihan</h1>
                    <p class="mt-2 text-base text-[#475569]">Informasi kesempatan kerja dan pelatihan keterampilan bagi masyarakat desa.</p>
                </div>
                <div class="flex gap-2">
                    <button v-for="k in ['', 'lowongan', 'pelatihan']" :key="k || 'all'" type="button" class="min-h-[38px] px-3 rounded-lg text-sm font-medium border" :class="filters.jenis === k ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'" @click="filterKind(k)">
                        {{ k === 'lowongan' ? 'Lowongan' : k === 'pelatihan' ? 'Pelatihan' : 'Semua' }}
                    </button>
                </div>
            </header>

            <div v-if="items.data.length > 0" class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-xl bg-white">
                <article v-for="item in items.data" :key="item.id" class="p-6 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge :label="item.kind === 'lowongan' ? 'Lowongan Kerja' : 'Pelatihan'" tone="info" />
                        <StatusBadge :label="item.status === 'open' ? 'Dibuka' : 'Ditutup'" :tone="item.status === 'open' ? 'success' : 'neutral'" />
                        <span v-if="item.deadline" class="text-xs text-[#475569]">Batas: {{ formatDate(item.deadline) }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ item.title }}</h2>
                    <p class="text-sm text-[#475569]">{{ item.organizer }}<span v-if="item.location"> · {{ item.location }}</span><span v-if="item.quota"> · Kuota {{ item.quota }} orang</span></p>
                    <p v-if="item.requirements" class="text-sm text-[#334155] whitespace-pre-line pt-1">{{ item.requirements }}</p>
                    <p v-if="item.contact_info" class="text-xs font-semibold text-[#1D4ED8] pt-1">Kontak / Pendaftaran: {{ item.contact_info }}</p>
                </article>
            </div>
            <EmptyState v-else title="Belum ada lowongan atau pelatihan" description="Informasi lowongan kerja maupun jadwal pelatihan keterampilan akan dipublikasikan di halaman ini." />
            <Pagination :links="items.links" :from="items.from" :to="items.to" :total="items.total" />
        </div>
    </PublicLayout>
</template>
