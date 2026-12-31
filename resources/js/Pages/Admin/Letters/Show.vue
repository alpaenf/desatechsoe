<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Printer, Download, MessageCircle } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, hasPermission, letterStatusLabel, letterStatusTone } from '@/utils/format';
import type { SharedProps } from '@/types';

const props = defineProps<{
    letter: {
        id: number;
        ticket_number: string;
        letter_number: string | null;
        applicant_name: string;
        applicant_nik: string;
        applicant_phone: string | null;
        applicant_address: string | null;
        purpose: string;
        additional_notes: string | null;
        status: string;
        staff_notes: string | null;
        verification_code: string | null;
        created_at: string;
        letter_type: { id: number; name: string; requires_kades_approval: boolean; estimated_days: number; is_html?: boolean };
        documents: Array<{ id: number; original_name: string; file_size: number }>;
        logs: Array<{ id: number; status: string; note: string | null; created_at: string; user: { name: string } | null }>;
    };
    previewBody: string;
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const canApprove = computed(() => hasPermission(user.value, 'letters.approve'));
const canProcess = computed(() => hasPermission(user.value, 'letters.process'));

const whatsappNotifyUrl = computed(() => {
    const raw = (props.letter.applicant_phone ?? '').replace(/\D/g, '');
    if (!raw) return null;
    const intl = raw.startsWith('0') ? `62${raw.slice(1)}` : raw.startsWith('62') ? raw : `62${raw}`;
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const trackUrl = `${origin}/layanan-surat/lacak?tiket=${encodeURIComponent(props.letter.ticket_number)}`;
    const statusText = letterStatusLabel(props.letter.status);
    const villageName = page.props.tenant?.name || 'Desa Ciwuni';
    const message = [
        `Halo ${props.letter.applicant_name},`,
        `Pembaruan status permohonan surat Anda di ${villageName}:`,
        `Nomor Tiket: ${props.letter.ticket_number}`,
        `Jenis Surat: ${props.letter.letter_type.name}`,
        `Status: ${statusText}`,
        props.letter.letter_number ? `Nomor Surat: ${props.letter.letter_number}` : '',
        props.letter.staff_notes ? `Catatan: ${props.letter.staff_notes}` : '',
        `Pantau / unduh salinan: ${trackUrl}`,
    ]
        .filter(Boolean)
        .join('\n');

    return `https://wa.me/${intl}?text=${encodeURIComponent(message)}`;
});

const form = useForm({
    status: props.letter.status === 'submitted' ? 'under_review' : props.letter.status,
    staff_notes: props.letter.staff_notes ?? '',
});

function updateStatus(nextStatus: string) {
    form.status = nextStatus;
    form.patch(`/admin/letters/${props.letter.id}/status`, { preserveScroll: true });
}
</script>

<template>
    <AdminLayout :title="`Permohonan ${letter.ticket_number}`" :subtitle="letter.letter_type.name">
        <template #actions>
            <Link href="/admin/letters" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium">Kembali</Link>
            <a
                v-if="hasPermission(user, 'letters.print')"
                :href="`/admin/letters/${letter.id}/print`"
                target="_blank"
                rel="noopener noreferrer"
                class="min-h-[40px] px-4 inline-flex items-center gap-1.5 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]"
            >
                <Printer class="w-4 h-4" aria-hidden="true" />
                <span>Cetak Surat</span>
            </a>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-6">
                <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#E2E8F0]">
                        <h2 class="text-base font-bold text-[#0F172A]">Data Pemohon</h2>
                        <StatusBadge :label="letterStatusLabel(letter.status)" :tone="letterStatusTone(letter.status)" />
                    </div>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-[#475569]">Nama Lengkap</dt>
                            <dd class="font-semibold text-[#0F172A] mt-0.5">{{ letter.applicant_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#475569]">NIK</dt>
                            <dd class="font-semibold text-[#0F172A] mt-0.5">{{ letter.applicant_nik }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#475569]">Telepon</dt>
                            <dd class="font-medium text-[#0F172A] mt-0.5">{{ letter.applicant_phone || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#475569]">Nomor Surat Resmi</dt>
                            <dd class="font-semibold text-[#1D4ED8] mt-0.5">{{ letter.letter_number || 'Belum diterbitkan' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-[#475569]">Alamat</dt>
                            <dd class="text-[#0F172A] mt-0.5">{{ letter.applicant_address || '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-[#475569]">Keperluan</dt>
                            <dd class="text-[#0F172A] font-medium mt-0.5">{{ letter.purpose }}</dd>
                        </div>
                    </dl>

                    <div v-if="letter.documents.length > 0" class="mt-5 pt-4 border-t border-[#E2E8F0]">
                        <p class="text-xs font-semibold text-[#475569] mb-2">Lampiran Persyaratan (Penyimpanan Privat)</p>
                        <ul class="space-y-2">
                            <li v-for="doc in letter.documents" :key="doc.id">
                                <a
                                    :href="`/admin/letters/${letter.id}/documents/${doc.id}`"
                                    class="inline-flex items-center gap-1.5 text-sm font-medium text-[#1D4ED8] hover:underline"
                                >
                                    <Download class="w-4 h-4" aria-hidden="true" />
                                    <span>{{ doc.original_name }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Pratinjau Isi Surat</h2>
                    <div
                        v-if="letter.letter_type.is_html"
                        class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-5 text-sm text-[#0F172A] leading-relaxed font-serif"
                        v-html="previewBody"
                    />
                    <div v-else class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-5 text-sm text-[#0F172A] leading-relaxed whitespace-pre-line font-serif">
                        {{ previewBody }}
                    </div>
                    <p class="mt-3 text-xs text-[#64748B]">
                        Kode verifikasi internal bukan pengganti Tanda Tangan Elektronik (TTE) tersertifikasi.
                    </p>
                </section>
            </div>

            <aside class="lg:col-span-5 space-y-6">
                <section v-if="canProcess || canApprove" class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Tindak Lanjut Permohonan</h2>
                    <div>
                        <label for="st-notes" class="block text-sm font-medium mb-1">Catatan Petugas (tampil pada pelacakan warga)</label>
                        <textarea id="st-notes" v-model="form.staff_notes" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" placeholder="Tambahkan catatan verifikasi atau alasan..." />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button v-if="canProcess" type="button" :disabled="form.processing" class="min-h-[40px] px-3 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]" @click="updateStatus('under_review')">
                            Proses Verifikasi
                        </button>
                        <button v-if="canProcess" type="button" :disabled="form.processing" class="min-h-[40px] px-3 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] text-sm font-medium text-[#B45309]" @click="updateStatus('need_revision')">
                            Minta Revisi
                        </button>
                        <button v-if="canApprove" type="button" :disabled="form.processing" class="min-h-[40px] px-3 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="updateStatus('approved')">
                            Setujui & Beri Nomor
                        </button>
                        <button v-if="canApprove || (!letter.letter_type.requires_kades_approval && canProcess)" type="button" :disabled="form.processing" class="min-h-[40px] px-3 rounded-lg bg-[#15803D] text-white text-sm font-semibold hover:bg-[#166534]" @click="updateStatus('completed')">
                            Tandai Selesai
                        </button>
                        <button v-if="canProcess" type="button" :disabled="form.processing" class="col-span-2 min-h-[40px] px-3 rounded-lg border border-[#FECACA] bg-[#FEF2F2] text-sm font-medium text-[#B91C1C]" @click="updateStatus('rejected')">
                            Tolak Permohonan
                        </button>
                    </div>

                    <div v-if="whatsappNotifyUrl" class="pt-4 border-t border-[#E2E8F0] space-y-1.5">
                        <a
                            :href="whatsappNotifyUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="min-h-[42px] w-full px-4 inline-flex items-center justify-center gap-2 rounded-lg border border-[#86EFAC] bg-[#F0FDF4] text-sm font-semibold text-[#15803D] hover:bg-[#DCFCE7] transition-colors"
                        >
                            <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Kirim Info via WhatsApp (Manual)</span>
                        </a>
                        <p class="text-[11px] text-[#64748B]">
                            Membuka aplikasi WhatsApp dengan pesan siap kirim. Pengiriman dilakukan manual oleh petugas (tidak memakai API otomatis).
                        </p>
                    </div>
                </section>

                <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                    <h2 class="text-base font-bold text-[#0F172A] mb-3">Riwayat Proses</h2>
                    <ul class="divide-y divide-[#E2E8F0] text-sm">
                        <li v-for="log in letter.logs" :key="log.id" class="py-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <StatusBadge :label="letterStatusLabel(log.status)" :tone="letterStatusTone(log.status)" />
                                <span class="text-xs text-[#64748B]">{{ formatDate(log.created_at, true) }}</span>
                            </div>
                            <p v-if="log.note" class="mt-1 text-xs text-[#334155]">{{ log.note }}</p>
                            <p v-if="log.user" class="text-xs text-[#64748B]">Oleh {{ log.user.name }}</p>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </AdminLayout>
</template>
