<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import QrCodeCanvas from '@/Components/QrCodeCanvas.vue';
import { formatDate } from '@/utils/format';

const props = defineProps<{
    letter: {
        ticket_number: string;
        letter_number: string | null;
        verification_code: string | null;
        approved_at: string | null;
        status: string;
        letter_type: {
            name: string;
            is_html?: boolean;
            signer_title?: string | null;
            signer_name?: string | null;
            signature_url?: string | null;
        };
        archive?: { issued_date: string; signed_by_name: string | null; verification_code: string | null } | null;
    };
    village: {
        name: string;
        district: string;
        regency: string;
        province: string;
        address: string | null;
        postal_code: string | null;
        phone: string | null;
        email: string | null;
        village_head_name: string | null;
        logo_url: string | null;
        service_hours?: string | null;
    };
    content: string;
}>();

const trackUrl = computed(() => {
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    return `${origin}/layanan-surat/lacak?tiket=${encodeURIComponent(props.letter.ticket_number)}`;
});

function printPage() {
    window.print();
}
</script>

<template>
    <Head :title="`Salinan ${letter.letter_type.name} - ${letter.ticket_number}`" />

    <div class="min-h-screen bg-[#E2E8F0] print:bg-white py-6 sm:py-8 print:py-0 px-4 print:px-0">
        <div class="max-w-[210mm] mx-auto mb-4 space-y-3 print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    :href="`/layanan-surat/lacak?tiket=${encodeURIComponent(letter.ticket_number)}`"
                    class="min-h-[44px] px-4 inline-flex items-center gap-2 rounded-lg border border-[#CBD5E1] bg-white text-sm font-semibold text-[#0F172A] hover:bg-[#F8FAFC]"
                >
                    <ArrowLeft class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Kembali ke Lacak Tiket</span>
                </Link>
                <button
                    type="button"
                    class="min-h-[44px] px-5 inline-flex items-center gap-2 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]"
                    @click="printPage"
                >
                    <Printer class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>

            <p class="rounded-lg border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3 text-xs sm:text-sm text-[#173B70]">
                <strong>Salinan digital internal.</strong> Gunakan tombol <strong>Cetak / Simpan PDF</strong> lalu pilih
                <strong>Simpan sebagai PDF</strong> untuk mengunduh berkas. Apabila instansi tujuan mewajibkan stempel basah asli,
                silakan ambil versi fisik di kantor desa
                <template v-if="village.service_hours"> ({{ village.service_hours }})</template>
                dengan membawa nomor tiket <strong>{{ letter.ticket_number }}</strong>.
            </p>
        </div>

        <div class="overflow-x-auto print:overflow-visible">
            <article class="min-w-[210mm] sm:min-w-0 max-w-[210mm] min-h-[297mm] mx-auto bg-white shadow-lg print:shadow-none px-12 py-12 text-[#000000] font-serif">
                <header class="text-center border-b-4 border-double border-black pb-4 mb-8 flex items-center gap-4">
                    <img
                        v-if="village.logo_url"
                        :src="village.logo_url"
                        :alt="village.name"
                        width="64"
                        height="64"
                        class="w-16 h-16 object-contain shrink-0"
                    />
                    <div class="flex-1">
                        <p class="text-sm font-bold uppercase tracking-wide">Pemerintah {{ village.regency }}</p>
                        <p class="text-sm font-bold uppercase">Kecamatan {{ village.district }}</p>
                        <p class="text-xl font-bold uppercase mt-0.5">{{ village.name }}</p>
                        <p class="text-xs mt-1 font-sans">
                            {{ village.address }}
                            <template v-if="village.postal_code"> {{ village.postal_code }}</template>
                            <template v-if="village.phone"> · Telp: {{ village.phone }}</template>
                        </p>
                    </div>
                </header>

                <div class="text-center mb-8">
                    <h1 class="text-lg font-bold underline uppercase">{{ letter.letter_type.name }}</h1>
                    <p class="text-sm mt-1">Nomor: {{ letter.letter_number || '................................' }}</p>
                </div>

                <div
                    v-if="letter.letter_type.is_html"
                    class="text-sm leading-relaxed mb-12"
                    v-html="content"
                />
                <div v-else class="text-sm leading-relaxed whitespace-pre-line mb-12">
                    {{ content }}
                </div>

                <div class="flex justify-end mt-12">
                    <div class="w-64 text-center text-sm">
                        <p>{{ village.name }}, {{ formatDate(letter.archive?.issued_date || letter.approved_at || new Date().toISOString()) }}</p>
                        <p class="mt-1">{{ letter.letter_type.signer_title || `Kepala ${village.name}` }}</p>
                        <div class="h-24 flex items-center justify-center my-1">
                            <img
                                v-if="letter.letter_type.signature_url"
                                :src="letter.letter_type.signature_url"
                                alt="Tanda tangan resmi"
                                class="max-h-24 max-w-full object-contain"
                            />
                        </div>
                        <p class="font-bold underline">
                            {{ letter.letter_type.signer_name || letter.archive?.signed_by_name || village.village_head_name || 'Kepala Desa' }}
                        </p>
                    </div>
                </div>

                <footer class="mt-14 pt-4 border-t border-gray-300 text-[11px] text-gray-600 font-sans flex items-center justify-between gap-4">
                    <div class="space-y-1 min-w-0">
                        <p>Tiket: <strong>{{ letter.ticket_number }}</strong></p>
                        <p v-if="letter.verification_code || letter.archive?.verification_code">
                            Kode Verifikasi Internal: <strong>{{ letter.verification_code || letter.archive?.verification_code }}</strong>
                        </p>
                        <p class="text-[10px] text-gray-500">
                            Pindai kode QR untuk membuka pelacakan & pencocokan arsip internal sistem desa. Bukan Tanda Tangan Elektronik (TTE) tersertifikasi BSrE/BSSN.
                        </p>
                    </div>
                    <QrCodeCanvas :value="trackUrl" :size="76" :label="`QR pelacakan tiket ${letter.ticket_number}`" />
                </footer>
            </article>
        </div>
    </div>
</template>
