<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TicketActions from '@/Components/TicketActions.vue';
import { formatDate } from '@/utils/format';
import type { SharedProps } from '@/types';

const props = defineProps<{
    dipItems: Array<{ id: number; title: string; classification: string; summary: string | null; responsible_unit: string | null; year: number | null; file_url: string | null }>;
    dikSummary: Array<{ id: number; title: string; exclusion_basis: string | null; exclusion_period: string | null; year: number | null }>;
    tracked: { ticket_number: string; status: string; information_needed: string; response_text: string | null; created_at: string; responded_at: string | null } | null;
    filters: { kategori: string; tiket: string };
}>();

const page = usePage<SharedProps>();
const ticketInput = ref(props.filters.tiket);

const form = useForm({
    requester_name: '',
    requester_email: '',
    requester_phone: '',
    information_needed: '',
    purpose: '',
});

function classLabel(c: string): string {
    return ({ berkala: 'Berkala', serta_merta: 'Serta-merta', setiap_saat: 'Setiap Saat', dikecualikan: 'Dikecualikan' } as Record<string, string>)[c] ?? c;
}

function reqStatusLabel(s: string): string {
    return ({ submitted: 'Masuk', verified: 'Diverifikasi', processed: 'Diproses', answered: 'Dijawab', rejected: 'Ditolak' } as Record<string, string>)[s] ?? s;
}

function filterClass(kategori: string) {
    router.get('/ppid', { kategori: kategori || undefined }, { preserveState: true, replace: true });
}

function searchTicket() {
    router.get('/ppid', { tiket: ticketInput.value.trim() || undefined }, { preserveState: true, replace: true });
}

function submitRequest() {
    form.post('/ppid/permohonan', { onSuccess: () => form.reset() });
}
</script>

<template>
    <PublicLayout title="PPID Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">PPID & Keterbukaan Informasi Publik</h1>
                <p class="mt-2 text-base text-[#475569]">Daftar Informasi Publik (DIP), ringkasan Informasi Dikecualikan (DIK), serta layanan permohonan informasi.</p>
            </header>

            <p v-if="page.props.flash.success" class="rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>

            <section>
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <h2 class="text-xl font-bold text-[#0F172A]">Daftar Informasi Publik (DIP)</h2>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="k in ['', 'berkala', 'serta_merta', 'setiap_saat']" :key="k || 'all'" type="button" class="min-h-[38px] px-3 rounded-lg text-sm font-medium border" :class="filters.kategori === k ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'" @click="filterClass(k)">
                            {{ k ? classLabel(k) : 'Semua' }}
                        </button>
                    </div>
                </div>

                <div v-if="dipItems.length > 0" class="divide-y divide-[#E2E8F0] border-t border-b border-[#E2E8F0] bg-white">
                    <div v-for="item in dipItems" :key="item.id" class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <StatusBadge :label="classLabel(item.classification)" tone="info" />
                                <span v-if="item.year" class="text-xs text-[#64748B]">{{ item.year }}</span>
                            </div>
                            <p class="font-bold text-[#0F172A]">{{ item.title }}</p>
                            <p v-if="item.summary" class="text-sm text-[#475569] mt-0.5">{{ item.summary }}</p>
                        </div>
                        <a v-if="item.file_url" :href="item.file_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1D4ED8] hover:underline shrink-0">
                            <Download class="w-4 h-4" aria-hidden="true" /> Unduh
                        </a>
                    </div>
                </div>
                <p v-else class="text-sm text-[#475569]">Belum ada dokumen DIP yang dipublikasikan untuk kategori ini.</p>
            </section>

            <section v-if="dikSummary.length > 0">
                <h2 class="text-xl font-bold text-[#0F172A] mb-3">Ringkasan Informasi Dikecualikan (DIK)</h2>
                <div class="divide-y divide-[#E2E8F0] border-t border-b border-[#E2E8F0] bg-white">
                    <div v-for="item in dikSummary" :key="item.id" class="p-4 text-sm">
                        <p class="font-semibold text-[#0F172A]">{{ item.title }}</p>
                        <p class="text-xs text-[#475569] mt-1">
                            Dasar pengecualian: {{ item.exclusion_basis || '-' }} · Masa pengecualian: {{ item.exclusion_period || '-' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <form class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4" @submit.prevent="submitRequest">
                    <h2 class="text-xl font-bold text-[#0F172A]">Ajukan Permohonan Informasi</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pi-name" class="block text-sm font-medium mb-1">Nama Pemohon</label>
                            <input id="pi-name" v-model="form.requester_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        </div>
                        <div>
                            <label for="pi-phone" class="block text-sm font-medium mb-1">No. Telepon / WA</label>
                            <input id="pi-phone" v-model="form.requester_phone" type="tel" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label for="pi-email" class="block text-sm font-medium mb-1">Email (opsional)</label>
                        <input id="pi-email" v-model="form.requester_email" type="email" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="pi-info" class="block text-sm font-medium mb-1">Rincian Informasi yang Dibutuhkan</label>
                        <textarea id="pi-info" v-model="form.information_needed" rows="3" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div>
                        <label for="pi-purp" class="block text-sm font-medium mb-1">Tujuan Penggunaan Informasi</label>
                        <input id="pi-purp" v-model="form.purpose" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <button type="submit" :disabled="form.processing" class="min-h-[44px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]">
                        Kirim Permohonan
                    </button>
                </form>

                <div class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                    <h2 class="text-xl font-bold text-[#0F172A]">Lacak Permohonan PPID</h2>
                    <form class="flex gap-2" @submit.prevent="searchTicket">
                        <label for="ppid-tiket" class="sr-only">Nomor Tiket PPID</label>
                        <input id="ppid-tiket" v-model="ticketInput" type="text" placeholder="PPID-..." class="flex-1 min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Cek</button>
                    </form>

                    <div v-if="tracked" class="pt-4 border-t border-[#E2E8F0] space-y-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-[#0F172A] break-all">{{ tracked.ticket_number }}</span>
                            <StatusBadge :label="reqStatusLabel(tracked.status)" :tone="tracked.status === 'answered' ? 'success' : tracked.status === 'rejected' ? 'danger' : 'info'" />
                        </div>
                        <TicketActions
                            :ticket-number="tracked.ticket_number"
                            service-label="Permohonan Informasi PPID"
                            :title="tracked.information_needed"
                            :status-label="reqStatusLabel(tracked.status)"
                            :submitted-at="formatDate(tracked.created_at, true)"
                            track-path="/ppid"
                            compact
                        />
                        <p class="text-[#475569]">{{ tracked.information_needed }}</p>
                        <div v-if="tracked.response_text" class="rounded-lg bg-[#EFF6FF] p-3 text-[#173B70] text-xs">
                            <p class="font-semibold mb-1">Tanggapan PPID:</p>
                            <p>{{ tracked.response_text }}</p>
                        </div>
                        <p class="text-xs text-[#64748B]">Diajukan: {{ formatDate(tracked.created_at, true) }}</p>
                    </div>
                    <p v-else-if="filters.tiket" class="pt-4 border-t border-[#E2E8F0] text-sm text-[#B45309]">
                        Nomor tiket {{ filters.tiket }} tidak ditemukan. Pastikan penulisan tiket sesuai.
                    </p>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
