<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/utils/format';

const props = defineProps<{
    commodities: Array<{
        id: number;
        name: string;
        category: string;
        unit: string;
        price: string | number;
        source: string | null;
        recorded_at: string;
        notes: string | null;
    }>;
    categories: string[];
    filters: { kategori: string };
}>();

const kategori = ref(props.filters.kategori);

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
}

function applyFilter() {
    router.get('/komoditas', { kategori: kategori.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Harga Komoditas Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Harga Komoditas</h1>
                    <p class="mt-2 text-base text-[#475569]">Catatan harga hasil pertanian, peternakan, dan pangan lokal berdasarkan tanggal pembaruan.</p>
                </div>
                <select v-if="categories.length > 0" v-model="kategori" aria-label="Filter kategori komoditas" class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                    <option value="">Semua Kategori</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
            </header>

            <section v-if="commodities.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Komoditas</th>
                                <th class="py-3 px-4 font-semibold">Kategori</th>
                                <th class="py-3 px-4 font-semibold text-right">Harga</th>
                                <th class="py-3 px-4 font-semibold">Sumber</th>
                                <th class="py-3 px-4 font-semibold">Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="item in commodities" :key="item.id">
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-[#0F172A]">{{ item.name }}</p>
                                    <p v-if="item.notes" class="text-xs text-[#64748B]">{{ item.notes }}</p>
                                </td>
                                <td class="py-3 px-4 text-[#475569] capitalize">{{ item.category }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap font-semibold text-[#173B70]">
                                    {{ rupiah(item.price) }} <span class="text-xs font-normal text-[#64748B]">/ {{ item.unit }}</span>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569]">{{ item.source || '-' }}</td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(item.recorded_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <EmptyState v-else title="Belum ada catatan harga komoditas" description="Harga komoditas desa akan tampil setelah dicatat oleh petugas ekonomi/BUMDes." />
        </div>
    </PublicLayout>
</template>
