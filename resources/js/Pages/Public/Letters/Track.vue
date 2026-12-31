<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Building2, FileDown, Lock } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TicketActions from '@/Components/TicketActions.vue';
import { formatDate, letterStatusLabel, letterStatusTone } from '@/utils/format';
import type { SharedProps } from '@/types';

const props = defineProps<{
    ticketQuery: string;
    isPrintUnlocked?: boolean;
    result: {
        ticket_number: string;
        letter_type: string;
        estimated_days: number;
        applicant_name: string;
        masked_nik: string;
        letter_number: string | null;
        status: string;
        staff_notes: string | null;
        created_at: string;
        completed_at: string | null;
        logs: Array<{ status: string; note: string | null; created_at: string }>;
    } | null;
}>();

const page = usePage<SharedProps>();
const ticket = ref(props.ticketQuery);
const tenant = computed(() => page.props.tenant);
const isReadyForPickupOrPrint = computed(
    () => props.result !== null && ['approved', 'completed'].includes(props.result.status),
);

const verifyForm = useForm({
    ticket_number: props.result?.ticket_number ?? props.ticketQuery,
    nik_last4: '',
});

function search() {
    router.get('/layanan-surat/lacak', { tiket: ticket.value.trim() || undefined }, { preserveState: true, replace: true });
}

function submitVerify() {
    if (!props.result) return;
    verifyForm.ticket_number = props.result.ticket_number;
    verifyForm.post('/layanan-surat/lacak/verifikasi', {
        preserveScroll: true,
    });
}
</script>

<template>
    <PublicLayout title="Lacak Permohonan Surat">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Lacak Permohonan Surat</h1>
                <p class="mt-2 text-base text-[#475569]">Masukkan nomor tiket yang Anda terima saat mengirim pengajuan.</p>
            </header>

            <p v-if="page.props.flash.success" class="mt-6 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>
            <p v-if="page.props.flash.error" class="mt-6 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#B91C1C]">
                {{ page.props.flash.error }}
            </p>

            <form class="mt-6 flex flex-col sm:flex-row gap-3" @submit.prevent="search">
                <label for="ticket-input" class="sr-only">Nomor Tiket</label>
                <input
                    id="ticket-input"
                    v-model="ticket"
                    type="text"
                    required
                    placeholder="Contoh: SRT-20261229-0001"
                    class="flex-1 min-h-[46px] rounded-lg border border-[#CBD5E1] bg-white px-4 text-sm text-[#0F172A]"
                />
                <button type="submit" class="min-h-[46px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]">
                    Cek Status
                </button>
            </form>

            <section v-if="result" class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 space-y-6">
                <div class="space-y-4 pb-5 border-b border-[#E2E8F0]">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-[#475569]">Nomor Tiket</p>
                            <p class="text-xl font-bold text-[#0F172A] break-all">{{ result.ticket_number }}</p>
                            <p class="text-sm text-[#475569] mt-0.5">{{ result.letter_type }}</p>
                        </div>
                        <StatusBadge :label="letterStatusLabel(result.status)" :tone="letterStatusTone(result.status)" />
                    </div>
                    <TicketActions
                        :ticket-number="result.ticket_number"
                        service-label="Layanan Surat Online"
                        :title="result.letter_type"
                        :status-label="letterStatusLabel(result.status)"
                        :submitted-at="formatDate(result.created_at, true)"
                        track-path="/layanan-surat/lacak"
                    />
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-[#475569]">Pemohon</dt>
                        <dd class="font-semibold text-[#0F172A] mt-0.5">{{ result.applicant_name }} ({{ result.masked_nik }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#475569]">Tanggal Pengajuan</dt>
                        <dd class="font-medium text-[#0F172A] mt-0.5">{{ formatDate(result.created_at, true) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#475569]">Estimasi SOP</dt>
                        <dd class="text-[#0F172A] mt-0.5">{{ result.estimated_days }} hari kerja</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#475569]">Nomor Surat Resmi</dt>
                        <dd class="font-semibold text-[#1D4ED8] mt-0.5">{{ result.letter_number || 'Menunggu penerbitan' }}</dd>
                    </div>
                </dl>

                <div v-if="result.staff_notes" class="rounded-lg bg-[#EFF6FF] border border-[#BFDBFE] p-4 text-sm text-[#173B70]">
                    <p class="font-semibold text-xs mb-1">Catatan Petugas</p>
                    <p>{{ result.staff_notes }}</p>
                </div>

                <div v-if="isReadyForPickupOrPrint" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#E2E8F0]">
                    <div class="rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] p-5 space-y-2">
                        <div class="flex items-center gap-2 text-[#15803D]">
                            <Building2 class="w-5 h-5 shrink-0" aria-hidden="true" />
                            <h2 class="text-sm font-bold">
                                {{ result.status === 'completed' ? 'Ambil Surat Fisik di Kantor Desa' : 'Surat Disetujui, Siap Diambil / Diproses' }}
                            </h2>
                        </div>
                        <p class="text-xs sm:text-sm text-[#166534]">
                            Tunjukkan nomor tiket <strong>{{ result.ticket_number }}</strong> (atau gambar bukti PNG) kepada petugas untuk mengambil versi cetak berstempel basah.
                        </p>
                        <dl class="pt-1 space-y-1 text-xs text-[#166534]">
                            <div v-if="tenant?.service_hours">
                                <dt class="inline font-semibold">Jam layanan: </dt>
                                <dd class="inline">{{ tenant.service_hours }}</dd>
                            </div>
                            <div v-if="tenant?.address">
                                <dt class="inline font-semibold">Lokasi: </dt>
                                <dd class="inline">{{ tenant.address }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-[#BFDBFE] bg-[#EFF6FF] p-5 space-y-3">
                        <div class="flex items-center gap-2 text-[#173B70]">
                            <FileDown class="w-5 h-5 shrink-0" aria-hidden="true" />
                            <h2 class="text-sm font-bold">Unduh / Cetak Salinan Online (PDF)</h2>
                        </div>

                        <template v-if="isPrintUnlocked">
                            <p class="text-xs sm:text-sm text-[#1E3A8A]">
                                Verifikasi NIK aktif pada sesi ini. Klik tombol di bawah untuk membuka lalu mencetak atau menyimpan surat sebagai PDF.
                            </p>
                            <Link
                                :href="`/layanan-surat/surat/${encodeURIComponent(result.ticket_number)}`"
                                class="min-h-[44px] w-full px-4 inline-flex items-center justify-center gap-2 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]"
                            >
                                <FileDown class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span>Buka & Cetak Surat (PDF)</span>
                            </Link>
                        </template>

                        <form v-else class="space-y-2.5" @submit.prevent="submitVerify">
                            <p class="text-xs text-[#1E3A8A] flex items-start gap-1.5">
                                <Lock class="w-3.5 h-3.5 shrink-0 mt-0.5" aria-hidden="true" />
                                <span>Untuk menjaga privasi pemohon, masukkan <strong>4 digit terakhir NIK</strong> sebelum membuka salinan surat.</span>
                            </p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <label for="nik-last4" class="sr-only">4 Digit Terakhir NIK</label>
                                <input
                                    id="nik-last4"
                                    v-model="verifyForm.nik_last4"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="4"
                                    pattern="[0-9]{4}"
                                    required
                                    placeholder="4 digit akhir NIK"
                                    class="flex-1 min-h-[44px] rounded-lg border border-[#93C5FD] bg-white px-3 text-sm text-[#0F172A] tracking-widest font-semibold"
                                />
                                <button
                                    type="submit"
                                    :disabled="verifyForm.processing"
                                    class="min-h-[44px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] disabled:opacity-60 shrink-0"
                                >
                                    {{ verifyForm.processing ? 'Memeriksa...' : 'Buka Surat' }}
                                </button>
                            </div>
                            <p v-if="verifyForm.errors.nik_last4" class="text-xs font-medium text-[#B91C1C]">
                                {{ verifyForm.errors.nik_last4 }}
                            </p>
                        </form>

                        <p class="text-[11px] text-[#334155]">
                            Salinan digital ini memakai kode verifikasi arsip internal, bukan TTE tersertifikasi BSrE/BSSN.
                        </p>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0F172A] mb-3">Riwayat Status</h2>
                    <ul class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="(log, idx) in result.logs" :key="idx" class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div>
                                <p class="font-semibold text-[#0F172A]">{{ letterStatusLabel(log.status) }}</p>
                                <p v-if="log.note" class="text-xs text-[#475569]">{{ log.note }}</p>
                            </div>
                            <span class="text-xs text-[#64748B]">{{ formatDate(log.created_at, true) }}</span>
                        </li>
                    </ul>
                </div>
            </section>

            <div v-else-if="ticketQuery" class="mt-8 rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-6 text-sm text-[#B91C1C]">
                Permohonan dengan nomor tiket <strong>{{ ticketQuery }}</strong> tidak ditemukan. Periksa kembali penulisan tiket Anda.
            </div>

            <div class="mt-8">
                <Link href="/layanan-surat" class="text-sm font-semibold text-[#1D4ED8] hover:underline">
                    Kembali ke formulir pengajuan surat
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
