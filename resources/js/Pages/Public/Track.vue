<script setup lang="ts">
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TicketActions from '@/Components/TicketActions.vue';
import { formatDate, letterStatusLabel } from '@/utils/format';

interface TrackResult {
    service: 'letter' | 'complaint' | 'ppid' | 'reservation';
    service_label: string;
    ticket_number: string;
    title: string;
    status: string;
    summary: string | null;
    meta: string[];
    response_title: string;
    response_text: string | null;
    created_at: string | null;
    updated_at: string | null;
    logs: Array<{ status: string; notes: string | null; created_at: string | null }>;
}

const props = defineProps<{
    ticketQuery: string;
    result: TrackResult | null;
}>();

const ticketInput = ref(props.ticketQuery);

function submit() {
    router.get(
        '/lacak',
        { tiket: ticketInput.value.trim().toUpperCase() || undefined },
        { preserveState: true, replace: true }
    );
}

function statusLabel(service: string, status: string): string {
    if (service === 'letter') return letterStatusLabel(status);
    const map: Record<string, string> = {
        submitted: 'Diterima',
        verified: 'Diverifikasi',
        assigned: 'Ditugaskan',
        in_progress: 'Ditindaklanjuti',
        processed: 'Diproses',
        answered: 'Dijawab',
        resolved: 'Selesai',
        closed: 'Ditutup',
        pending: 'Menunggu Konfirmasi',
        confirmed: 'Dikonfirmasi',
        completed: 'Selesai',
        rejected: 'Ditolak',
        cancelled: 'Dibatalkan',
    };
    return map[status] ?? status;
}

function statusTone(status: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (['approved', 'completed', 'resolved', 'answered', 'confirmed', 'closed'].includes(status)) return 'success';
    if (['rejected', 'cancelled'].includes(status)) return 'danger';
    if (['need_revision', 'pending', 'submitted'].includes(status)) return 'warning';
    return 'info';
}

const prefixes = [
    { prefix: 'SRT-', label: 'Permohonan Surat', href: '/layanan-surat' },
    { prefix: 'ADU-', label: 'Pengaduan & Aspirasi', href: '/pengaduan' },
    { prefix: 'PPID-', label: 'Permohonan Informasi', href: '/ppid' },
    { prefix: 'RSV-', label: 'Reservasi Wisata', href: '/wisata' },
];
</script>

<template>
    <PublicLayout title="Lacak Status Tiket">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-8">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Lacak Status Tiket</h1>
                <p class="mt-2 text-base text-[#475569]">
                    Masukkan nomor tiket layanan tanpa perlu login untuk memantau proses permohonan surat, pengaduan, PPID, atau reservasi wisata.
                </p>

                <form class="mt-6 flex flex-col sm:flex-row gap-3" @submit.prevent="submit">
                    <div class="relative flex-1">
                        <label for="unified-ticket" class="sr-only">Nomor Tiket Layanan</label>
                        <Search class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2" aria-hidden="true" />
                        <input
                            id="unified-ticket"
                            v-model="ticketInput"
                            type="text"
                            placeholder="Contoh: SRT-20261230-0001"
                            class="w-full min-h-[46px] rounded-lg border border-[#CBD5E1] bg-white pl-10 pr-3 text-sm font-medium text-[#0F172A]"
                        />
                    </div>
                    <button
                        type="submit"
                        class="min-h-[46px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] transition-colors shrink-0"
                    >
                        Cek Status
                    </button>
                </form>
            </header>

            <section v-if="result" class="bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 space-y-5">
                <div class="space-y-4 pb-5 border-b border-[#E2E8F0]">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1D4ED8]">{{ result.service_label }}</p>
                            <h2 class="mt-1 text-xl font-bold text-[#0F172A] break-all">{{ result.ticket_number }}</h2>
                        </div>
                        <StatusBadge :label="statusLabel(result.service, result.status)" :tone="statusTone(result.status)" />
                    </div>
                    <TicketActions
                        :ticket-number="result.ticket_number"
                        :service-label="result.service_label"
                        :title="result.title"
                        :status-label="statusLabel(result.service, result.status)"
                        :submitted-at="result.created_at ? formatDate(result.created_at, true) : null"
                        track-path="/lacak"
                    />
                </div>

                <div class="space-y-1.5 text-sm">
                    <p class="font-semibold text-[#0F172A]">{{ result.title }}</p>
                    <p v-if="result.summary" class="text-[#475569]">{{ result.summary }}</p>
                    <p v-for="line in result.meta" :key="line" class="text-xs text-[#64748B]">{{ line }}</p>
                </div>

                <div v-if="result.response_text" class="rounded-lg bg-[#EFF6FF] border border-[#BFDBFE] p-4 text-sm text-[#173B70]">
                    <p class="font-semibold mb-1">{{ result.response_title }}</p>
                    <p class="whitespace-pre-line">{{ result.response_text }}</p>
                </div>

                <div
                    v-if="result.service === 'letter' && ['approved', 'completed'].includes(result.status)"
                    class="rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                >
                    <div class="text-sm text-[#166534]">
                        <p class="font-bold">Surat Anda siap diambil atau dicetak</p>
                        <p class="text-xs mt-0.5">Lihat jam pengambilan di kantor desa atau buka salinan digital (PDF) dengan verifikasi 4 digit terakhir NIK.</p>
                    </div>
                    <Link
                        :href="`/layanan-surat/lacak?tiket=${encodeURIComponent(result.ticket_number)}`"
                        class="min-h-[44px] px-4 inline-flex items-center justify-center rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] shrink-0"
                    >
                        Ambil / Unduh Surat
                    </Link>
                </div>

                <div v-if="result.logs.length > 0" class="pt-4 border-t border-[#E2E8F0]">
                    <h3 class="text-sm font-bold text-[#0F172A] mb-3">Riwayat Proses</h3>
                    <ol class="space-y-3 border-l-2 border-[#E2E8F0] pl-4">
                        <li v-for="(log, idx) in result.logs" :key="idx" class="text-sm">
                            <p class="font-semibold text-[#0F172A]">{{ statusLabel(result.service, log.status) }}</p>
                            <p v-if="log.notes" class="text-[#475569]">{{ log.notes }}</p>
                            <p v-if="log.created_at" class="text-xs text-[#64748B]">{{ formatDate(log.created_at, true) }}</p>
                        </li>
                    </ol>
                </div>

                <p class="pt-3 border-t border-[#E2E8F0] text-xs text-[#64748B]">
                    Diajukan: {{ formatDate(result.created_at, true) }}
                    <span v-if="result.updated_at"> · Pembaruan terakhir: {{ formatDate(result.updated_at, true) }}</span>
                </p>
            </section>

            <div
                v-else-if="ticketQuery"
                class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-5 text-sm text-[#92400E]"
            >
                Nomor tiket <strong>{{ ticketQuery }}</strong> tidak ditemukan. Periksa kembali penulisan awalan dan angka tiket Anda.
            </div>

            <section class="space-y-3">
                <h2 class="text-sm font-bold text-[#0F172A]">Format Nomor Tiket yang Didukung</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <Link
                        v-for="item in prefixes"
                        :key="item.prefix"
                        :href="item.href"
                        class="rounded-lg border border-[#E2E8F0] bg-white p-4 hover:border-[#2563EB] transition-colors flex items-center justify-between gap-3"
                    >
                        <div>
                            <p class="text-sm font-bold text-[#173B70]">{{ item.prefix }}...</p>
                            <p class="text-xs text-[#475569]">{{ item.label }}</p>
                        </div>
                        <span class="text-xs font-medium text-[#1D4ED8]">Ajukan</span>
                    </Link>
                </div>
                <p class="text-xs text-[#64748B]">
                    Demi perlindungan data pribadi, informasi sensitif seperti NIK dan nomor telepon pemohon tidak ditampilkan pada halaman pelacakan publik.
                </p>
            </section>
        </div>
    </PublicLayout>
</template>
