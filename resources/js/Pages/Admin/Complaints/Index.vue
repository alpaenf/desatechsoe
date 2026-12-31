<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Download, MessageSquareText } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { formatDate, hasPermission } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

interface ComplaintItem {
    id: number;
    ticket_number: string;
    type: 'pengaduan' | 'aspirasi';
    category: string;
    title: string;
    description: string;
    location: string | null;
    is_anonymous: boolean;
    reporter_name: string | null;
    reporter_phone: string | null;
    attachment_path: string | null;
    attachment_name: string | null;
    status: string;
    admin_response: string | null;
    created_at: string;
    responded_at: string | null;
    responder?: { id: number; name: string } | null;
}

const props = defineProps<{
    complaints: Paginated<ComplaintItem>;
    counts: {
        all: number;
        submitted: number;
        in_progress: number;
        resolved: number;
    };
    filters: {
        status: string;
        type: string;
    };
}>();

const page = usePage<SharedProps>();
const canRespond = computed(() => hasPermission(page.props.auth.user, 'complaints.respond'));

const activeComplaint = ref<ComplaintItem | null>(null);
const respondForm = useForm({
    status: 'verified',
    admin_response: '',
});

function statusLabel(s: string): string {
    const map: Record<string, string> = {
        submitted: 'Diterima',
        verified: 'Diverifikasi',
        assigned: 'Ditugaskan',
        in_progress: 'Ditindaklanjuti',
        resolved: 'Selesai',
        rejected: 'Ditolak',
        closed: 'Ditutup',
    };
    return map[s] ?? s;
}

function statusTone(s: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (s === 'resolved' || s === 'closed') return 'success';
    if (s === 'rejected') return 'danger';
    if (s === 'in_progress' || s === 'assigned' || s === 'verified') return 'info';
    return 'warning';
}

function typeLabel(t: string): string {
    const map: Record<string, string> = {
        pengaduan: 'Pengaduan',
        aspirasi: 'Aspirasi',
    };
    return map[t] ?? t;
}

function applyFilter(next: { status?: string; type?: string }) {
    const status = next.status !== undefined ? next.status : props.filters.status;
    const type = next.type !== undefined ? next.type : props.filters.type;
    router.get(
        '/admin/complaints',
        { status: status || undefined, type: type || undefined },
        { preserveState: true, replace: true }
    );
}

function openRespond(item: ComplaintItem) {
    activeComplaint.value = item;
    respondForm.clearErrors();
    respondForm.status = item.status === 'submitted' ? 'verified' : item.status;
    respondForm.admin_response = item.admin_response ?? '';
}

function submitRespond() {
    if (!activeComplaint.value) return;
    respondForm.patch(`/admin/complaints/${activeComplaint.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            activeComplaint.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Pengaduan & Aspirasi"
        subtitle="Pantau dan tindak lanjuti laporan, aspirasi, serta saran warga secara terstruktur"
    >
        <div class="space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs font-medium text-[#475569]">Total Laporan</p>
                    <p class="mt-1 text-2xl font-bold text-[#0F172A]">{{ counts.all }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs font-medium text-[#475569]">Baru Masuk</p>
                    <p class="mt-1 text-2xl font-bold text-[#B45309]">{{ counts.submitted }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs font-medium text-[#475569]">Ditindaklanjuti</p>
                    <p class="mt-1 text-2xl font-bold text-[#1D4ED8]">{{ counts.in_progress }}</p>
                </div>
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-4">
                    <p class="text-xs font-medium text-[#475569]">Selesai</p>
                    <p class="mt-1 text-2xl font-bold text-[#15803D]">{{ counts.resolved }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label for="cmp-status" class="sr-only">Filter status</label>
                    <select
                        id="cmp-status"
                        :value="filters.status"
                        class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm"
                        @change="applyFilter({ status: ($event.target as HTMLSelectElement).value })"
                    >
                        <option value="">Semua Status</option>
                        <option value="submitted">Diterima</option>
                        <option value="verified">Diverifikasi</option>
                        <option value="assigned">Ditugaskan</option>
                        <option value="in_progress">Ditindaklanjuti</option>
                        <option value="resolved">Selesai</option>
                        <option value="rejected">Ditolak</option>
                        <option value="closed">Ditutup</option>
                    </select>
                </div>
                <div>
                    <label for="cmp-type" class="sr-only">Filter jenis laporan</label>
                    <select
                        id="cmp-type"
                        :value="filters.type"
                        class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm"
                        @change="applyFilter({ type: ($event.target as HTMLSelectElement).value })"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="pengaduan">Pengaduan</option>
                        <option value="aspirasi">Aspirasi</option>
                    </select>
                </div>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="complaints.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Tiket & Jenis</th>
                                <th class="py-3 px-4 font-semibold">Subjek & Pelapor</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Tanggal</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="item in complaints.data" :key="item.id">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <p class="font-semibold text-[#0F172A]">{{ item.ticket_number }}</p>
                                    <p class="text-xs text-[#64748B]">{{ typeLabel(item.type) }} · {{ item.category }}</p>
                                </td>
                                <td class="py-3 px-4 max-w-md">
                                    <p class="font-medium text-[#0F172A]">{{ item.title }}</p>
                                    <p class="text-xs text-[#64748B] mt-0.5">
                                        {{ item.is_anonymous ? 'Pelapor Anonim' : (item.reporter_name || 'Tanpa nama') }}
                                        <span v-if="!item.is_anonymous && item.reporter_phone"> · {{ item.reporter_phone }}</span>
                                    </p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge :label="statusLabel(item.status)" :tone="statusTone(item.status)" />
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    {{ formatDate(item.created_at) }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            v-if="item.attachment_path"
                                            :href="`/admin/complaints/${item.id}/attachment`"
                                            class="min-h-[36px] px-2.5 inline-flex items-center gap-1 rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#1D4ED8] hover:bg-[#EFF6FF]"
                                            :aria-label="`Unduh lampiran ${item.ticket_number}`"
                                        >
                                            <Download class="w-3.5 h-3.5" aria-hidden="true" />
                                            Lampiran
                                        </a>
                                        <button
                                            type="button"
                                            class="min-h-[36px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                                            @click="openRespond(item)"
                                        >
                                            <MessageSquareText class="w-3.5 h-3.5" aria-hidden="true" />
                                            {{ canRespond ? 'Tindak Lanjut' : 'Detail' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState
                        title="Belum ada pengaduan atau aspirasi"
                        description="Laporan yang dikirim warga melalui portal pengaduan akan tampil di halaman ini."
                    />
                </div>
            </section>

            <Pagination :links="complaints.links" :from="complaints.from" :to="complaints.to" :total="complaints.total" />
        </div>

        <ModalDialog
            :open="Boolean(activeComplaint)"
            :title="`Laporan ${activeComplaint?.ticket_number ?? ''}`"
            max-width="lg"
            @close="activeComplaint = null"
        >
            <div v-if="activeComplaint" class="space-y-4">
                <div class="rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] p-4 text-sm space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-[#0F172A]">{{ activeComplaint.title }}</span>
                        <StatusBadge :label="statusLabel(activeComplaint.status)" :tone="statusTone(activeComplaint.status)" />
                    </div>
                    <p class="text-xs text-[#64748B]">
                        {{ typeLabel(activeComplaint.type) }} · {{ activeComplaint.category }}
                        <span v-if="activeComplaint.location"> · Lokasi: {{ activeComplaint.location }}</span>
                    </p>
                    <p class="text-[#334155] whitespace-pre-line">{{ activeComplaint.description }}</p>
                    <p class="text-xs text-[#475569] pt-1 border-t border-[#E2E8F0]">
                        Pelapor:
                        {{ activeComplaint.is_anonymous ? 'Anonim' : (activeComplaint.reporter_name || '-') }}
                        <span v-if="!activeComplaint.is_anonymous && activeComplaint.reporter_phone"> ({{ activeComplaint.reporter_phone }})</span>
                    </p>
                </div>

                <form v-if="canRespond" class="space-y-4" @submit.prevent="submitRespond">
                    <div>
                        <label for="cr-status" class="block text-sm font-medium mb-1">Perbarui Status</label>
                        <select id="cr-status" v-model="respondForm.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="verified">Diverifikasi</option>
                            <option value="assigned">Ditugaskan</option>
                            <option value="in_progress">Ditindaklanjuti</option>
                            <option value="resolved">Selesai</option>
                            <option value="rejected">Ditolak</option>
                            <option value="closed">Ditutup</option>
                        </select>
                    </div>
                    <div>
                        <label for="cr-resp" class="block text-sm font-medium mb-1">Tanggapan Pemerintah Desa</label>
                        <textarea id="cr-resp" v-model="respondForm.admin_response" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" placeholder="Sampaikan perkembangan atau penyelesaian tindak lanjut..." />
                        <p v-if="respondForm.errors.admin_response" class="mt-1 text-xs text-[#B91C1C]">{{ respondForm.errors.admin_response }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="activeComplaint = null">Batal</button>
                        <button type="submit" :disabled="respondForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                            {{ respondForm.processing ? 'Menyimpan...' : 'Simpan Tanggapan' }}
                        </button>
                    </div>
                </form>

                <div v-else-if="activeComplaint.admin_response" class="rounded-lg bg-[#EFF6FF] p-3.5 text-sm text-[#173B70]">
                    <p class="font-semibold mb-1">Tanggapan Resmi:</p>
                    <p>{{ activeComplaint.admin_response }}</p>
                </div>
            </div>
        </ModalDialog>
    </AdminLayout>
</template>
