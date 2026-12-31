<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Search, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

interface GuestbookItem {
    id: number;
    visit_date: string;
    name: string;
    institution: string | null;
    phone: string | null;
    purpose: string;
    visit_target: string | null;
    notes: string | null;
}

const props = defineProps<{
    entries: Paginated<GuestbookItem>;
    filters: { q: string };
}>();

const searchInput = ref(props.filters.q);
const deleteTarget = ref<GuestbookItem | null>(null);

function runSearch() {
    router.get('/admin/guestbook', { q: searchInput.value.trim() || undefined }, { preserveState: true, replace: true });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/guestbook/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Buku Tamu Digital"
        subtitle="Catatan kunjungan tamu dan keperluan layanan di kantor desa"
    >
        <div class="space-y-6">
            <form class="flex flex-col sm:flex-row gap-2 max-w-md" @submit.prevent="runSearch">
                <div class="relative flex-1">
                    <label for="gb-search" class="sr-only">Cari nama, instansi, atau keperluan</label>
                    <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true" />
                    <input
                        id="gb-search"
                        v-model="searchInput"
                        type="search"
                        placeholder="Cari nama, instansi, atau keperluan..."
                        class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm"
                    />
                </div>
                <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8]">
                    Cari
                </button>
            </form>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="entries.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Tanggal</th>
                                <th class="py-3 px-4 font-semibold">Nama & Instansi</th>
                                <th class="py-3 px-4 font-semibold">Keperluan</th>
                                <th class="py-3 px-4 font-semibold">Menemui</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="item in entries.data" :key="item.id">
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    {{ formatDate(item.visit_date) }}
                                </td>
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ item.name }}</p>
                                    <p class="text-xs text-[#64748B]">
                                        {{ item.institution || 'Pribadi' }}
                                        <span v-if="item.phone"> · {{ item.phone }}</span>
                                    </p>
                                </td>
                                <td class="py-3 px-4 max-w-md">
                                    <p class="text-[#334155]">{{ item.purpose }}</p>
                                    <p v-if="item.notes" class="text-xs text-[#64748B] mt-0.5">{{ item.notes }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    {{ item.visit_target || '-' }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                        :aria-label="`Hapus catatan ${item.name}`"
                                        @click="deleteTarget = item"
                                    >
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState
                        title="Belum ada catatan kunjungan"
                        description="Pengisian buku tamu digital oleh pengunjung kantor desa akan tercatat di sini."
                    />
                </div>
            </section>

            <Pagination :links="entries.links" :from="entries.from" :to="entries.to" :total="entries.total" />
        </div>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus catatan buku tamu?"
            :message="`Catatan kunjungan dari '${deleteTarget?.name ?? ''}' akan dihapus.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
