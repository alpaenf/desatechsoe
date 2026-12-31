<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate, letterStatusLabel, letterStatusTone, maskNik } from '@/utils/format';
import type { Paginated } from '@/types';

interface LetterRow {
    id: number;
    ticket_number: string;
    letter_number: string | null;
    applicant_name: string;
    applicant_nik: string;
    purpose: string;
    status: string;
    created_at: string;
    letter_type?: { id: number; name: string } | null;
}

const props = defineProps<{
    requests: Paginated<LetterRow>;
    counts: Record<string, number>;
    archives: Array<{ id: number; letter_request_id: number | null; letter_number: string; recipient_name: string; subject: string; issued_date: string }>;
    filters: { q: string; status: string };
}>();

const search = ref(props.filters.q);

function applyFilter(status = props.filters.status) {
    router.get('/admin/letters', { q: search.value || undefined, status: status || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Permohonan Surat" subtitle="Verifikasi, proses, setujui, terbitkan nomor surat otomatis, dan kelola arsip.">
        <template #actions>
            <Link href="/admin/letter-types" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Jenis & Template
            </Link>
            <a href="/layanan-surat" target="_blank" rel="noopener noreferrer" class="min-h-[40px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]">
                Form Publik Warga
            </a>
        </template>

        <div class="mb-5 flex flex-col lg:flex-row gap-3">
            <form class="flex flex-1 gap-2 max-w-md" @submit.prevent="applyFilter()">
                <label for="let-search" class="sr-only">Cari tiket atau pemohon</label>
                <input id="let-search" v-model="search" type="search" placeholder="Cari tiket, nama, NIK, nomor surat..." class="flex-1 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">Cari</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="s in ['', 'submitted', 'under_review', 'need_revision', 'approved', 'completed']"
                    :key="s || 'all'"
                    type="button"
                    class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                    :class="filters.status === s ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                    @click="applyFilter(s)"
                >
                    {{ s ? letterStatusLabel(s) : 'Semua' }} ({{ s ? counts[s] ?? 0 : counts.all }})
                </button>
            </div>
        </div>

        <div v-if="requests.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Tiket / Jenis Surat</th>
                            <th class="py-3 px-4 font-semibold">Pemohon</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold">Tanggal</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="row in requests.data" :key="row.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ row.ticket_number }}</p>
                                <p class="text-xs text-[#475569]">{{ row.letter_type?.name }}</p>
                                <p v-if="row.letter_number" class="text-xs font-medium text-[#1D4ED8]">{{ row.letter_number }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-medium text-[#0F172A]">{{ row.applicant_name }}</p>
                                <p class="text-xs text-[#64748B]">{{ maskNik(row.applicant_nik) }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="letterStatusLabel(row.status)" :tone="letterStatusTone(row.status)" />
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(row.created_at) }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <Link :href="`/admin/letters/${row.id}`" class="inline-flex min-h-[34px] px-3 items-center rounded-lg bg-[#EFF6FF] text-[#1D4ED8] text-xs font-semibold hover:bg-[#DBEAFE]">
                                    Detail & Proses
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <EmptyState v-else title="Belum ada permohonan surat" description="Permohonan yang diajukan warga melalui halaman Layanan Surat akan masuk ke daftar ini." />

        <Pagination :links="requests.links" :from="requests.from" :to="requests.to" :total="requests.total" />

        <section v-if="archives.length > 0" class="mt-10 bg-white border border-[#E2E8F0] rounded-xl p-6">
            <h2 class="text-base font-bold text-[#0F172A] mb-3">Arsip Surat Diterbitkan Terbaru</h2>
            <ul class="divide-y divide-[#E2E8F0] text-sm">
                <li v-for="arc in archives" :key="arc.id" class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <p class="font-semibold text-[#0F172A]">{{ arc.letter_number }}</p>
                        <p class="text-xs text-[#475569]">{{ arc.recipient_name }} · {{ arc.subject }}</p>
                    </div>
                    <span class="text-xs text-[#64748B]">{{ formatDate(arc.issued_date) }}</span>
                </li>
            </ul>
        </section>
    </AdminLayout>
</template>
