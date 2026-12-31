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
    books: Paginated<{
        id: number;
        title: string;
        author: string | null;
        category: string;
        publisher: string | null;
        published_year: number | null;
        shelf_location: string | null;
        stock_total: number;
        stock_available: number;
        description: string | null;
        ebook_url: string | null;
    }>;
    categories: string[];
    filters: { q: string; kategori: string };
}>();

const search = ref(props.filters.q);
const kategori = ref(props.filters.kategori);

function applyFilter() {
    router.get('/perpustakaan', { q: search.value || undefined, kategori: kategori.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Perpustakaan Digital Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Perpustakaan Digital Desa</h1>
                <p class="mt-2 text-base text-[#475569]">Katalog koleksi bacaan, informasi ketersediaan buku, dan dokumen digital berhak distribusi.</p>

                <form class="mt-6 grid grid-cols-1 sm:grid-cols-12 gap-3" @submit.prevent="applyFilter">
                    <input v-model="search" type="search" placeholder="Cari judul atau penulis..." aria-label="Cari buku" class="sm:col-span-6 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                    <select v-model="kategori" aria-label="Filter kategori buku" class="sm:col-span-4 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                        <option value="">Semua Kategori</option>
                        <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                    </select>
                    <button type="submit" class="sm:col-span-2 min-h-[42px] rounded-lg bg-[#173B70] text-white text-sm font-semibold">Cari</button>
                </form>
            </header>

            <div v-if="books.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <article v-for="b in books.data" :key="b.id" class="bg-white border border-[#E2E8F0] rounded-xl p-5 flex flex-col gap-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <StatusBadge :label="b.category" tone="info" />
                        <StatusBadge :label="b.stock_available > 0 ? `Tersedia (${b.stock_available})` : 'Sedang Dipinjam'" :tone="b.stock_available > 0 ? 'success' : 'warning'" />
                    </div>
                    <h2 class="text-base font-bold text-[#0F172A]">{{ b.title }}</h2>
                    <p class="text-xs text-[#475569]">
                        {{ b.author || 'Penulis tidak tercantum' }}
                        <span v-if="b.published_year"> · {{ b.published_year }}</span>
                    </p>
                    <p v-if="b.description" class="text-sm text-[#334155] line-clamp-3">{{ b.description }}</p>
                    <div class="mt-auto pt-3 border-t border-[#E2E8F0] flex items-center justify-between gap-2 text-xs text-[#64748B]">
                        <span>{{ b.shelf_location ? `Rak: ${b.shelf_location}` : (b.publisher || '') }}</span>
                        <a v-if="b.ebook_url" :href="b.ebook_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-[#1D4ED8] hover:underline">
                            <Download class="w-3.5 h-3.5" aria-hidden="true" /> Unduh PDF
                        </a>
                    </div>
                </article>
            </div>
            <EmptyState v-else title="Belum ada koleksi buku" description="Katalog buku perpustakaan desa akan muncul setelah diinput oleh petugas." />
            <Pagination :links="books.links" :from="books.from" :to="books.to" :total="books.total" />
        </div>
    </PublicLayout>
</template>
