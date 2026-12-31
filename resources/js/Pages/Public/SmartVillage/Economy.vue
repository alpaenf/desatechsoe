<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import type { Paginated } from '@/types';

const props = defineProps<{
    umkms: Paginated<{
        id: number;
        name: string;
        category: string;
        owner_name: string | null;
        description: string | null;
        featured_products: string | null;
        address: string | null;
        whatsapp: string | null;
        operating_hours: string | null;
        photo_url: string | null;
        is_verified: boolean;
    }>;
    categories: string[];
    bumdesUnits: Array<{
        id: number;
        name: string;
        sector: string;
        description: string | null;
        products_services: string | null;
        contact_phone: string | null;
        report_summary: string | null;
    }>;
    filters: { q: string; kategori: string };
}>();

const search = ref(props.filters.q);
const kategori = ref(props.filters.kategori);

function applyFilter() {
    router.get('/ekonomi', { q: search.value || undefined, kategori: kategori.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="UMKM & BUMDes">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">UMKM & BUMDes</h1>
                <p class="mt-2 text-base text-[#475569]">Direktori usaha mikro, kecil, menengah warga serta unit usaha Badan Usaha Milik Desa.</p>
            </header>

            <section v-if="bumdesUnits.length > 0" class="space-y-4">
                <h2 class="text-xl font-bold text-[#0F172A]">Unit Usaha BUMDes</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <article v-for="unit in bumdesUnits" :key="unit.id" class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-2">
                        <div class="flex items-center gap-2">
                            <StatusBadge :label="unit.sector" tone="info" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0F172A]">{{ unit.name }}</h3>
                        <p v-if="unit.description" class="text-sm text-[#475569]">{{ unit.description }}</p>
                        <p v-if="unit.products_services" class="text-sm text-[#0F172A]"><span class="font-semibold">Layanan/Produk:</span> {{ unit.products_services }}</p>
                        <p v-if="unit.contact_phone" class="text-xs text-[#475569]">Kontak: {{ unit.contact_phone }}</p>
                        <p v-if="unit.report_summary" class="pt-2 border-t border-[#E2E8F0] text-xs text-[#475569]">{{ unit.report_summary }}</p>
                    </article>
                </div>
            </section>

            <section class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h2 class="text-xl font-bold text-[#0F172A]">Direktori UMKM Desa</h2>
                    <form class="flex flex-wrap gap-2" @submit.prevent="applyFilter">
                        <input v-model="search" type="search" placeholder="Cari usaha atau produk..." aria-label="Cari UMKM" class="min-h-[40px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                        <select v-model="kategori" aria-label="Filter kategori UMKM" class="min-h-[40px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                        <button type="submit" class="min-h-[40px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">Cari</button>
                    </form>
                </div>

                <div v-if="umkms.data.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <article v-for="u in umkms.data" :key="u.id" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col">
                        <img v-if="u.photo_url" :src="u.photo_url" :alt="u.name" width="480" height="300" loading="lazy" class="w-full aspect-[16/10] object-cover bg-[#F1F5F9]" />
                        <div class="p-5 flex-1 flex flex-col gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :label="u.category" tone="neutral" />
                                <StatusBadge v-if="u.is_verified" label="Terverifikasi" tone="success" />
                            </div>
                            <h3 class="text-base font-bold text-[#0F172A]">{{ u.name }}</h3>
                            <p v-if="u.featured_products" class="text-sm text-[#173B70] font-medium">{{ u.featured_products }}</p>
                            <p v-if="u.description" class="text-sm text-[#475569] line-clamp-3">{{ u.description }}</p>
                            <div class="mt-auto pt-3 text-xs text-[#475569] space-y-1">
                                <p v-if="u.address">{{ u.address }}</p>
                                <p v-if="u.operating_hours">Jam buka: {{ u.operating_hours }}</p>
                                <a v-if="u.whatsapp" :href="`https://wa.me/${u.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer" class="inline-block font-semibold text-[#15803D] hover:underline">
                                    Hubungi WhatsApp
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
                <EmptyState v-else title="Belum ada data UMKM" description="Usaha warga yang didaftarkan pemerintah desa akan tampil di direktori ini." />
                <Pagination :links="umkms.links" :from="umkms.from" :to="umkms.to" :total="umkms.total" />
            </section>
        </div>
    </PublicLayout>
</template>
