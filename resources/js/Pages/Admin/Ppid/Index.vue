<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Trash2, Download, MessageSquareText } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

interface InfoItem {
    id: number;
    title: string;
    classification: 'berkala' | 'serta_merta' | 'setiap_saat' | 'dikecualikan';
    summary: string | null;
    responsible_unit: string | null;
    exclusion_basis: string | null;
    exclusion_period: string | null;
    year: number | null;
    is_published: boolean;
    file_url: string | null;
}

interface InfoRequest {
    id: number;
    ticket_number: string;
    requester_name: string;
    requester_phone: string;
    requester_email: string | null;
    information_needed: string;
    purpose: string;
    status: string;
    response_text: string | null;
    created_at: string;
    responded_at: string | null;
    handler?: { id: number; name: string } | null;
}

defineProps<{
    infoItems: InfoItem[];
    infoRequests: Paginated<InfoRequest>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'ppid.manage'));

const tab = ref<'dip' | 'requests'>('dip');
const createOpen = ref(false);
const deleteItem = ref<InfoItem | null>(null);
const activeRequest = ref<InfoRequest | null>(null);

const infoForm = useForm({
    title: '',
    classification: 'berkala' as InfoItem['classification'],
    summary: '',
    responsible_unit: '',
    exclusion_basis: '',
    exclusion_period: '',
    year: new Date().getFullYear(),
    is_published: true,
    file: null as File | null,
});

const respondForm = useForm({
    status: 'verified',
    response_text: '',
});

function classLabel(c: string): string {
    const map: Record<string, string> = {
        berkala: 'Berkala',
        serta_merta: 'Serta-merta',
        setiap_saat: 'Setiap Saat',
        dikecualikan: 'Dikecualikan',
    };
    return map[c] ?? c;
}

function reqStatusLabel(s: string): string {
    const map: Record<string, string> = {
        submitted: 'Masuk',
        verified: 'Diverifikasi',
        processed: 'Diproses',
        answered: 'Dijawab',
        rejected: 'Ditolak',
    };
    return map[s] ?? s;
}

function reqStatusTone(s: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (s === 'answered') return 'success';
    if (s === 'rejected') return 'danger';
    if (s === 'processed' || s === 'verified') return 'info';
    return 'warning';
}

function onFileChange(files: File[]) {
    infoForm.file = files[0] ?? null;
}

function submitInfo() {
    infoForm.post('/admin/ppid/info', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            infoForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteItem.value) return;
    router.delete(`/admin/ppid/info/${deleteItem.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteItem.value = null;
        },
    });
}

function openRespond(req: InfoRequest) {
    activeRequest.value = req;
    respondForm.clearErrors();
    respondForm.status = req.status === 'submitted' ? 'verified' : req.status;
    respondForm.response_text = req.response_text ?? '';
}

function submitRespond() {
    if (!activeRequest.value) return;
    respondForm.patch(`/admin/ppid/requests/${activeRequest.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            activeRequest.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="PPID Desa"
        subtitle="Kelola Daftar Informasi Publik (DIP), Informasi Dikecualikan (DIK), dan permohonan informasi warga"
    >
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab PPID">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'dip'"
                        class="min-h-[38px] px-4 rounded-md text-sm font-medium transition-colors"
                        :class="tab === 'dip' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'"
                        @click="tab = 'dip'"
                    >
                        Daftar Informasi ({{ infoItems.length }})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'requests'"
                        class="min-h-[38px] px-4 rounded-md text-sm font-medium transition-colors"
                        :class="tab === 'requests' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'"
                        @click="tab = 'requests'"
                    >
                        Permohonan ({{ infoRequests.total }})
                    </button>
                </div>

                <button
                    v-if="canManage && tab === 'dip'"
                    type="button"
                    class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5"
                    @click="createOpen = true"
                >
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Informasi
                </button>
            </div>

            <section v-if="tab === 'dip'" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="infoItems.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Judul & Ringkasan</th>
                                <th class="py-3 px-4 font-semibold">Klasifikasi</th>
                                <th class="py-3 px-4 font-semibold">Unit / Tahun</th>
                                <th class="py-3 px-4 font-semibold">Berkas</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="item in infoItems" :key="item.id">
                                <td class="py-3 px-4 max-w-md">
                                    <p class="font-medium text-[#0F172A]">{{ item.title }}</p>
                                    <p v-if="item.summary" class="text-xs text-[#64748B] mt-0.5">{{ item.summary }}</p>
                                    <p v-if="item.classification === 'dikecualikan'" class="text-xs text-[#B45309] mt-1">
                                        Dasar: {{ item.exclusion_basis || '-' }} · Masa: {{ item.exclusion_period || '-' }}
                                    </p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge
                                        :label="classLabel(item.classification)"
                                        :tone="item.classification === 'dikecualikan' ? 'warning' : 'info'"
                                    />
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    <p>{{ item.responsible_unit || '-' }}</p>
                                    <p class="text-[#64748B]">{{ item.year || '-' }}</p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a
                                        v-if="item.file_url"
                                        :href="item.file_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-[#1D4ED8] hover:underline"
                                    >
                                        <Download class="w-3.5 h-3.5" aria-hidden="true" /> Unduh
                                    </a>
                                    <span v-else class="text-xs text-[#64748B]">-</span>
                                </td>
                                <td v-if="canManage" class="py-3 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                        :aria-label="`Hapus ${item.title}`"
                                        @click="deleteItem = item"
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
                        title="Belum ada daftar informasi publik"
                        description="Tambahkan dokumen DIP atau ringkasan DIK untuk ditampilkan pada halaman PPID."
                    />
                </div>
            </section>

            <section v-else class="space-y-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div v-if="infoRequests.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Tiket & Pemohon</th>
                                    <th class="py-3 px-4 font-semibold">Informasi Diminta</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                    <th class="py-3 px-4 font-semibold">Tanggal</th>
                                    <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="req in infoRequests.data" :key="req.id">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <p class="font-semibold text-[#0F172A]">{{ req.ticket_number }}</p>
                                        <p class="text-xs text-[#475569]">{{ req.requester_name }} · {{ req.requester_phone }}</p>
                                    </td>
                                    <td class="py-3 px-4 max-w-md">
                                        <p class="text-[#0F172A] line-clamp-2">{{ req.information_needed }}</p>
                                        <p class="text-xs text-[#64748B] mt-0.5">Tujuan: {{ req.purpose }}</p>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <StatusBadge :label="reqStatusLabel(req.status)" :tone="reqStatusTone(req.status)" />
                                    </td>
                                    <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                        {{ formatDate(req.created_at) }}
                                    </td>
                                    <td v-if="canManage" class="py-3 px-4 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="min-h-[36px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                                            @click="openRespond(req)"
                                        >
                                            <MessageSquareText class="w-3.5 h-3.5" aria-hidden="true" />
                                            Tanggapi
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6">
                        <EmptyState
                            title="Belum ada permohonan informasi"
                            description="Permohonan informasi publik yang diajukan warga melalui halaman PPID akan muncul di sini."
                        />
                    </div>
                </div>
                <Pagination :links="infoRequests.links" :from="infoRequests.from" :to="infoRequests.to" :total="infoRequests.total" />
            </section>
        </div>

        <ModalDialog :open="createOpen" title="Tambah Daftar Informasi Publik" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitInfo">
                <div>
                    <label for="info-title" class="block text-sm font-medium mb-1">Judul Informasi</label>
                    <input id="info-title" v-model="infoForm.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="infoForm.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ infoForm.errors.title }}</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="info-class" class="block text-sm font-medium mb-1">Klasifikasi</label>
                        <select id="info-class" v-model="infoForm.classification" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="berkala">Berkala</option>
                            <option value="serta_merta">Serta-merta</option>
                            <option value="setiap_saat">Setiap Saat</option>
                            <option value="dikecualikan">Dikecualikan (DIK)</option>
                        </select>
                    </div>
                    <div>
                        <label for="info-year" class="block text-sm font-medium mb-1">Tahun</label>
                        <input id="info-year" v-model.number="infoForm.year" type="number" min="2000" max="2100" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="info-unit" class="block text-sm font-medium mb-1">Unit Penanggung Jawab</label>
                    <input id="info-unit" v-model="infoForm.responsible_unit" type="text" placeholder="Sekretariat Desa" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="info-summary" class="block text-sm font-medium mb-1">Ringkasan (opsional)</label>
                    <textarea id="info-summary" v-model="infoForm.summary" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <template v-if="infoForm.classification === 'dikecualikan'">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg bg-[#FFFBEB] border border-[#FDE68A] p-3.5">
                        <div>
                            <label for="info-basis" class="block text-xs font-semibold text-[#92400E] mb-1">Dasar Pengecualian</label>
                            <input id="info-basis" v-model="infoForm.exclusion_basis" type="text" class="w-full min-h-[40px] rounded-lg border border-[#FCD34D] bg-white px-3 text-sm" />
                        </div>
                        <div>
                            <label for="info-period" class="block text-xs font-semibold text-[#92400E] mb-1">Masa Pengecualian</label>
                            <input id="info-period" v-model="infoForm.exclusion_period" type="text" placeholder="Mis. Selama masa berlaku" class="w-full min-h-[40px] rounded-lg border border-[#FCD34D] bg-white px-3 text-sm" />
                        </div>
                    </div>
                </template>
                <div v-if="infoForm.classification !== 'dikecualikan'">
                    <label for="info-file" class="block text-sm font-medium mb-1">Berkas Lampiran (PDF/DOC/XLS, maks. 10 MB)</label>
                    <FilePicker id="info-file" accept=".pdf,.doc,.docx,.xls,.xlsx" button-label="Pilih Berkas Lampiran" @change="onFileChange" />
                    <p v-if="infoForm.errors.file" class="mt-1 text-xs text-[#B91C1C]">{{ infoForm.errors.file }}</p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="infoForm.is_published" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Publikasikan di halaman PPID
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="infoForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ infoForm.processing ? 'Menyimpan...' : 'Simpan Informasi' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="Boolean(activeRequest)" :title="`Tanggapi ${activeRequest?.ticket_number ?? ''}`" max-width="lg" @close="activeRequest = null">
            <form v-if="activeRequest" class="space-y-4" @submit.prevent="submitRespond">
                <div class="rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] p-3.5 text-sm space-y-1">
                    <p><span class="font-semibold">Pemohon:</span> {{ activeRequest.requester_name }} ({{ activeRequest.requester_phone }})</p>
                    <p><span class="font-semibold">Informasi:</span> {{ activeRequest.information_needed }}</p>
                    <p><span class="font-semibold">Tujuan:</span> {{ activeRequest.purpose }}</p>
                </div>
                <div>
                    <label for="resp-status" class="block text-sm font-medium mb-1">Status Permohonan</label>
                    <select id="resp-status" v-model="respondForm.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                        <option value="verified">Diverifikasi</option>
                        <option value="processed">Diproses</option>
                        <option value="answered">Dijawab</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
                <div>
                    <label for="resp-text" class="block text-sm font-medium mb-1">Tanggapan PPID</label>
                    <textarea id="resp-text" v-model="respondForm.response_text" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" placeholder="Tuliskan jawaban atau alasan penolakan yang jelas untuk pemohon..." />
                    <p v-if="respondForm.errors.response_text" class="mt-1 text-xs text-[#B91C1C]">{{ respondForm.errors.response_text }}</p>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="activeRequest = null">Batal</button>
                    <button type="submit" :disabled="respondForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ respondForm.processing ? 'Menyimpan...' : 'Simpan Tanggapan' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteItem)"
            title="Hapus informasi publik?"
            :message="`Dokumen '${deleteItem?.title ?? ''}' akan dihapus dari daftar PPID.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteItem = null"
        />
    </AdminLayout>
</template>
