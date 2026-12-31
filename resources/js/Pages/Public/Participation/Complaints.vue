<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import FilePicker from '@/Components/FilePicker.vue';
import TicketActions from '@/Components/TicketActions.vue';
import { formatDate } from '@/utils/format';
import type { SharedProps } from '@/types';

const props = defineProps<{
    ticketQuery: string;
    tracked: {
        ticket_number: string;
        type: string;
        category: string;
        title: string;
        status: string;
        admin_response: string | null;
        created_at: string;
        responded_at: string | null;
    } | null;
}>();

const page = usePage<SharedProps>();
const ticketInput = ref(props.ticketQuery);

const form = useForm({
    type: 'pengaduan',
    category: 'infrastruktur',
    title: '',
    description: '',
    location: '',
    is_anonymous: false,
    reporter_name: '',
    reporter_phone: '',
    attachment: null as File | null,
});

function setFile(files: File[]) {
    form.attachment = files[0] ?? null;
}

function submit() {
    form.post('/pengaduan', { forceFormData: true });
}

function track() {
    router.get('/pengaduan', { tiket: ticketInput.value.trim() || undefined }, { preserveState: true, replace: true });
}

function statusLabel(s: string): string {
    return ({ submitted: 'Masuk', verified: 'Diverifikasi', assigned: 'Ditugaskan', in_progress: 'Diproses', resolved: 'Selesai', rejected: 'Ditolak', closed: 'Ditutup' } as Record<string, string>)[s] ?? s;
}
</script>

<template>
    <PublicLayout title="Pengaduan & Aspirasi Masyarakat">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Pengaduan & Aspirasi</h1>
                <p class="mt-2 text-base text-[#475569]">Laporkan kendala fasilitas umum, layanan desa, atau sampaikan usulan pembangunan.</p>
            </header>

            <p v-if="page.props.flash.success" class="mt-6 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                <form class="lg:col-span-7 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 space-y-4" @submit.prevent="submit">
                    <h2 class="text-xl font-bold text-[#0F172A]">Kirim Laporan atau Usulan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="cp-type" class="block text-sm font-medium mb-1">Jenis</label>
                            <select id="cp-type" v-model="form.type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                                <option value="pengaduan">Pengaduan</option>
                                <option value="aspirasi">Aspirasi / Usulan</option>
                            </select>
                        </div>
                        <div>
                            <label for="cp-cat" class="block text-sm font-medium mb-1">Kategori</label>
                            <select id="cp-cat" v-model="form.category" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                                <option value="infrastruktur">Infrastruktur / Jalan</option>
                                <option value="pelayanan">Pelayanan Desa</option>
                                <option value="kebersihan">Kebersihan & Lingkungan</option>
                                <option value="keamanan">Keamanan</option>
                                <option value="sosial">Sosial</option>
                                <option value="pembangunan">Usulan Pembangunan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-[#0F172A]">
                        <input v-model="form.is_anonymous" type="checkbox" class="w-4 h-4 accent-[#173B70]" />
                        <span>Kirim sebagai laporan anonim (sembunyikan nama dan kontak)</span>
                    </label>

                    <div v-if="!form.is_anonymous" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="cp-name" class="block text-sm font-medium mb-1">Nama Pelapor</label>
                            <input id="cp-name" v-model="form.reporter_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        </div>
                        <div>
                            <label for="cp-phone" class="block text-sm font-medium mb-1">No. Telepon / WA (opsional)</label>
                            <input id="cp-phone" v-model="form.reporter_phone" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label for="cp-title" class="block text-sm font-medium mb-1">Judul Laporan</label>
                        <input id="cp-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="cp-loc" class="block text-sm font-medium mb-1">Lokasi Kejadian (opsional)</label>
                        <input id="cp-loc" v-model="form.location" type="text" placeholder="Dusun, RT/RW, atau patokan lokasi" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="cp-desc" class="block text-sm font-medium mb-1">Uraian Lengkap</label>
                        <textarea id="cp-desc" v-model="form.description" rows="4" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div>
                        <label for="cp-file" class="block text-sm font-medium mb-1.5">Bukti Foto / Dokumen (opsional)</label>
                        <FilePicker
                            id="cp-file"
                            accept="image/jpeg,image/png,.pdf"
                            button-label="Pilih Foto atau PDF"
                            hint="Bukti disimpan privat dan hanya dapat dibuka oleh petugas desa yang berwenang."
                            @change="setFile"
                        />
                    </div>
                    <button type="submit" :disabled="form.processing" class="min-h-[44px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]">
                        Kirim Laporan
                    </button>
                </form>

                <aside class="lg:col-span-5 bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4 h-fit">
                    <h2 class="text-xl font-bold text-[#0F172A]">Lacak Tiket Laporan</h2>
                    <form class="flex gap-2" @submit.prevent="track">
                        <label for="cp-tiket" class="sr-only">Nomor Tiket Pengaduan</label>
                        <input id="cp-tiket" v-model="ticketInput" type="text" placeholder="ADU-..." class="flex-1 min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Cek</button>
                    </form>

                    <div v-if="tracked" class="pt-4 border-t border-[#E2E8F0] space-y-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-[#0F172A] break-all">{{ tracked.ticket_number }}</span>
                            <StatusBadge :label="statusLabel(tracked.status)" :tone="tracked.status === 'resolved' || tracked.status === 'closed' ? 'success' : tracked.status === 'rejected' ? 'danger' : 'info'" />
                        </div>
                        <TicketActions
                            :ticket-number="tracked.ticket_number"
                            service-label="Pengaduan & Aspirasi"
                            :title="tracked.title"
                            :status-label="statusLabel(tracked.status)"
                            :submitted-at="formatDate(tracked.created_at, true)"
                            track-path="/pengaduan"
                            compact
                        />
                        <p class="font-semibold text-[#0F172A]">{{ tracked.title }}</p>
                        <p class="text-xs text-[#64748B]">Dikirim {{ formatDate(tracked.created_at, true) }}</p>
                        <div v-if="tracked.admin_response" class="rounded-lg bg-[#EFF6FF] p-3 text-xs text-[#173B70] mt-2">
                            <p class="font-semibold mb-1">Tanggapan Pemerintah Desa:</p>
                            <p>{{ tracked.admin_response }}</p>
                        </div>
                    </div>
                    <p v-else-if="ticketQuery" class="text-sm text-[#B91C1C]">Tiket {{ ticketQuery }} tidak ditemukan.</p>
                </aside>
            </div>
        </div>
    </PublicLayout>
</template>
