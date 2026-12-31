<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Pencil, Trash2, Upload, Download, FileText } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import SimpleBarChart from '@/Components/SimpleBarChart.vue';
import { hasPermission } from '@/utils/format';
import type { SharedProps } from '@/types';

interface FinanceItem {
    id: number;
    type: 'pendapatan' | 'belanja' | 'pembiayaan';
    category: string;
    name: string;
    budget_amount: string | number;
    realization_amount: string | number;
    notes: string | null;
}

interface FinanceDocument {
    id: number;
    title: string;
    document_type: string;
    original_name: string;
    file_url: string | null;
    is_published: boolean;
}

interface FinanceYear {
    id: number;
    year: number;
    title: string | null;
    data_source: string;
    is_published: boolean;
    is_verified: boolean;
    items?: FinanceItem[];
    documents?: FinanceDocument[];
}

const props = defineProps<{
    years: FinanceYear[];
    selectedYear: FinanceYear | null;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'finance.manage'));

const yearModalOpen = ref(false);
const itemModalOpen = ref(false);
const docModalOpen = ref(false);
const editingItem = ref<FinanceItem | null>(null);
const deleteTarget = ref<{ kind: 'item' | 'doc'; id: number; label: string } | null>(null);

const yearForm = useForm({
    year: new Date().getFullYear(),
    title: '',
    data_source: 'Input manual pemerintah desa',
    is_published: true,
    is_verified: false,
});

const itemForm = useForm({
    type: 'belanja' as 'pendapatan' | 'belanja' | 'pembiayaan',
    category: '',
    name: '',
    budget_amount: 0,
    realization_amount: 0,
    notes: '',
});

const docForm = useForm({
    title: '',
    document_type: 'apbdes',
    file: null as File | null,
    is_published: true,
});

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val || 0));
}

function pct(real: number | string, budget: number | string): string {
    const b = Number(budget || 0);
    if (b <= 0) return '0%';
    return `${Math.round((Number(real || 0) / b) * 100)}%`;
}

function docTypeLabel(type: string): string {
    const map: Record<string, string> = {
        apbdes: 'APBDes',
        perdes: 'Perdes APBDes',
        lpj: 'LPJ',
        realisasi: 'Realisasi',
        lainnya: 'Lainnya',
    };
    return map[type] ?? type;
}

const summary = computed(() => {
    const s = {
        pendapatan_budget: 0,
        pendapatan_realization: 0,
        belanja_budget: 0,
        belanja_realization: 0,
        pembiayaan_budget: 0,
        pembiayaan_realization: 0,
    };
    for (const item of props.selectedYear?.items ?? []) {
        s[`${item.type}_budget`] += Number(item.budget_amount || 0);
        s[`${item.type}_realization`] += Number(item.realization_amount || 0);
    }
    return s;
});

const chartItems = computed(() => [
    { label: 'Anggaran Pendapatan', count: summary.value.pendapatan_budget },
    { label: 'Realisasi Pendapatan', count: summary.value.pendapatan_realization },
    { label: 'Anggaran Belanja', count: summary.value.belanja_budget },
    { label: 'Realisasi Belanja', count: summary.value.belanja_realization },
]);

function switchYear(event: Event) {
    const id = (event.target as HTMLSelectElement).value;
    router.get('/admin/finance', { year_id: id || undefined }, { preserveState: true });
}

function openCreateYear() {
    yearForm.reset();
    yearForm.clearErrors();
    yearModalOpen.value = true;
}

function submitYear() {
    yearForm.post('/admin/finance/years', {
        onSuccess: () => {
            yearModalOpen.value = false;
            yearForm.reset();
        },
    });
}

function openCreateItem() {
    editingItem.value = null;
    itemForm.reset();
    itemForm.clearErrors();
    itemModalOpen.value = true;
}

function openEditItem(item: FinanceItem) {
    editingItem.value = item;
    itemForm.clearErrors();
    itemForm.type = item.type;
    itemForm.category = item.category;
    itemForm.name = item.name;
    itemForm.budget_amount = Number(item.budget_amount);
    itemForm.realization_amount = Number(item.realization_amount);
    itemForm.notes = item.notes ?? '';
    itemModalOpen.value = true;
}

function submitItem() {
    if (!props.selectedYear) return;
    if (editingItem.value) {
        itemForm.put(`/admin/finance/items/${editingItem.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                itemModalOpen.value = false;
            },
        });
    } else {
        itemForm.post(`/admin/finance/years/${props.selectedYear.id}/items`, {
            preserveScroll: true,
            onSuccess: () => {
                itemModalOpen.value = false;
                itemForm.reset();
            },
        });
    }
}

function openUploadDoc() {
    docForm.reset();
    docForm.clearErrors();
    docModalOpen.value = true;
}

function onDocFileChange(files: File[]) {
    docForm.file = files[0] ?? null;
}

function submitDoc() {
    if (!props.selectedYear) return;
    docForm.post(`/admin/finance/years/${props.selectedYear.id}/documents`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            docModalOpen.value = false;
            docForm.reset();
        },
    });
}

function executeDelete() {
    if (!deleteTarget.value) return;
    const url =
        deleteTarget.value.kind === 'item'
            ? `/admin/finance/items/${deleteTarget.value.id}`
            : `/admin/finance/documents/${deleteTarget.value.id}`;
    router.delete(url, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="APBDes & Keuangan"
        subtitle="Kelola publikasi tahun anggaran, pos pendapatan/belanja/pembiayaan, dan dokumen keuangan desa"
    >
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div v-if="years.length > 0" class="flex items-center gap-2">
                        <label for="admin-fy-select" class="text-sm font-medium text-[#475569]">Tahun</label>
                        <select
                            id="admin-fy-select"
                            :value="selectedYear?.id"
                            class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm font-semibold text-[#0F172A]"
                            @change="switchYear"
                        >
                            <option v-for="y in years" :key="y.id" :value="y.id">{{ y.year }}</option>
                        </select>
                    </div>
                    <template v-if="selectedYear">
                        <StatusBadge
                            :label="selectedYear.is_published ? 'Dipublikasikan' : 'Draft'"
                            :tone="selectedYear.is_published ? 'success' : 'neutral'"
                        />
                        <StatusBadge
                            :label="selectedYear.is_verified ? 'Terverifikasi' : 'Belum Diverifikasi'"
                            :tone="selectedYear.is_verified ? 'info' : 'warning'"
                        />
                    </template>
                </div>

                <div v-if="canManage" class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] inline-flex items-center gap-1.5"
                        @click="openCreateYear"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Tahun Anggaran
                    </button>
                    <button
                        v-if="selectedYear"
                        type="button"
                        class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] inline-flex items-center gap-1.5"
                        @click="openUploadDoc"
                    >
                        <Upload class="w-4 h-4" aria-hidden="true" />
                        Unggah PDF
                    </button>
                    <button
                        v-if="selectedYear"
                        type="button"
                        class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5"
                        @click="openCreateItem"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Tambah Pos
                    </button>
                </div>
            </div>

            <div
                v-if="selectedYear"
                class="space-y-6"
            >
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Pendapatan ({{ selectedYear.year }})</p>
                        <p class="mt-1.5 text-xl font-bold text-[#0F172A]">{{ rupiah(summary.pendapatan_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">
                            dari {{ rupiah(summary.pendapatan_budget) }} ({{ pct(summary.pendapatan_realization, summary.pendapatan_budget) }})
                        </p>
                    </div>
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Belanja ({{ selectedYear.year }})</p>
                        <p class="mt-1.5 text-xl font-bold text-[#173B70]">{{ rupiah(summary.belanja_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">
                            dari {{ rupiah(summary.belanja_budget) }} ({{ pct(summary.belanja_realization, summary.belanja_budget) }})
                        </p>
                    </div>
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                        <p class="text-xs font-medium text-[#475569]">Pembiayaan ({{ selectedYear.year }})</p>
                        <p class="mt-1.5 text-xl font-bold text-[#0F172A]">{{ rupiah(summary.pembiayaan_realization) }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">
                            dari {{ rupiah(summary.pembiayaan_budget) }} ({{ pct(summary.pembiayaan_realization, summary.pembiayaan_budget) }})
                        </p>
                    </div>
                </div>

                <section
                    v-if="(selectedYear.items?.length ?? 0) > 0"
                    class="bg-white border border-[#E2E8F0] rounded-xl p-5"
                >
                    <h2 class="text-sm font-semibold text-[#0F172A] mb-3">
                        Ringkasan anggaran dan realisasi ({{ selectedYear.year }})
                    </h2>
                    <SimpleBarChart :items="chartItems" color="#173B70" label="Perbandingan Anggaran dan Realisasi" />
                </section>

                <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#0F172A]">Rincian Pos APBDes</h2>
                            <p class="text-xs text-[#64748B]">Sumber: {{ selectedYear.data_source }}</p>
                        </div>
                        <span class="text-xs text-[#475569]">{{ selectedYear.items?.length ?? 0 }} pos</span>
                    </div>

                    <div v-if="(selectedYear.items?.length ?? 0) > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Jenis & Bidang</th>
                                    <th class="py-3 px-4 font-semibold">Uraian Pos</th>
                                    <th class="py-3 px-4 font-semibold text-right">Anggaran</th>
                                    <th class="py-3 px-4 font-semibold text-right">Realisasi</th>
                                    <th class="py-3 px-4 font-semibold text-right">Capaian</th>
                                    <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="item in selectedYear.items" :key="item.id">
                                    <td class="py-3 px-4">
                                        <p class="font-medium capitalize text-[#1D4ED8]">{{ item.type }}</p>
                                        <p class="text-xs text-[#64748B]">{{ item.category }}</p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <p class="font-medium text-[#0F172A]">{{ item.name }}</p>
                                        <p v-if="item.notes" class="text-xs text-[#64748B] mt-0.5">{{ item.notes }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap text-[#334155]">
                                        {{ rupiah(item.budget_amount) }}
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap font-semibold text-[#0F172A]">
                                        {{ rupiah(item.realization_amount) }}
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap text-xs font-semibold text-[#173B70]">
                                        {{ pct(item.realization_amount, item.budget_amount) }}
                                    </td>
                                    <td v-if="canManage" class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#475569] hover:bg-[#F1F5F9]"
                                                :aria-label="`Edit ${item.name}`"
                                                @click="openEditItem(item)"
                                            >
                                                <Pencil class="w-4 h-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                                :aria-label="`Hapus ${item.name}`"
                                                @click="deleteTarget = { kind: 'item', id: item.id, label: item.name }"
                                            >
                                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6">
                        <EmptyState
                            title="Belum ada pos anggaran"
                            description="Tambahkan pos pendapatan, belanja, atau pembiayaan untuk tahun anggaran ini."
                        />
                    </div>
                </section>

                <section class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h2 class="text-base font-semibold text-[#0F172A]">Dokumen Keuangan (PDF)</h2>
                        <span class="text-xs text-[#475569]">{{ selectedYear.documents?.length ?? 0 }} berkas</span>
                    </div>

                    <ul v-if="(selectedYear.documents?.length ?? 0) > 0" class="divide-y divide-[#E2E8F0] text-sm">
                        <li
                            v-for="doc in selectedYear.documents"
                            :key="doc.id"
                            class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2"
                        >
                            <div class="flex items-start gap-2.5 min-w-0">
                                <FileText class="w-4 h-4 mt-0.5 text-[#173B70] shrink-0" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-medium text-[#0F172A] truncate">{{ doc.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ docTypeLabel(doc.document_type) }} · {{ doc.original_name }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a
                                    v-if="doc.file_url"
                                    :href="doc.file_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="min-h-[36px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#1D4ED8] hover:bg-[#EFF6FF]"
                                >
                                    <Download class="w-3.5 h-3.5" aria-hidden="true" />
                                    Unduh
                                </a>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                    :aria-label="`Hapus dokumen ${doc.title}`"
                                    @click="deleteTarget = { kind: 'doc', id: doc.id, label: doc.title }"
                                >
                                    <Trash2 class="w-4 h-4" aria-hidden="true" />
                                </button>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-[#475569]">Belum ada dokumen PDF yang diunggah untuk tahun ini.</p>
                </section>

                <p class="text-xs text-[#64748B]">
                    Modul ini hanya digunakan untuk memublikasikan ringkasan transparansi APBDes kepada warga, bukan pengganti atau sinkronisasi otomatis dengan aplikasi keuangan resmi (Siskeudes).
                </p>
            </div>

            <EmptyState
                v-else
                title="Belum ada tahun anggaran"
                description="Buat tahun anggaran terlebih dahulu untuk mulai mencatat pos APBDes dan mengunggah dokumen transparansi."
            >
                <template #action>
                    <button
                        v-if="canManage"
                        type="button"
                        class="min-h-[44px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8]"
                        @click="openCreateYear"
                    >
                        Buat Tahun Anggaran
                    </button>
                </template>
            </EmptyState>
        </div>

        <ModalDialog :open="yearModalOpen" title="Tambah Tahun Anggaran" @close="yearModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitYear">
                <div>
                    <label for="fy-year" class="block text-sm font-medium mb-1">Tahun</label>
                    <input id="fy-year" v-model.number="yearForm.year" type="number" min="2000" max="2100" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="yearForm.errors.year" class="mt-1 text-xs text-[#B91C1C]">{{ yearForm.errors.year }}</p>
                </div>
                <div>
                    <label for="fy-title" class="block text-sm font-medium mb-1">Judul Ringkasan (opsional)</label>
                    <input id="fy-title" v-model="yearForm.title" type="text" placeholder="APBDes Tahun Anggaran..." class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="fy-source" class="block text-sm font-medium mb-1">Sumber Data</label>
                    <input id="fy-source" v-model="yearForm.data_source" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex flex-wrap gap-5 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input v-model="yearForm.is_published" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                        Publikasikan ke portal warga
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input v-model="yearForm.is_verified" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                        Tandai terverifikasi admin
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="yearModalOpen = false">Batal</button>
                    <button type="submit" :disabled="yearForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ yearForm.processing ? 'Menyimpan...' : 'Simpan Tahun' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="itemModalOpen" :title="editingItem ? 'Edit Pos Anggaran' : 'Tambah Pos Anggaran'" max-width="lg" @close="itemModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitItem">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fi-type" class="block text-sm font-medium mb-1">Jenis</label>
                        <select id="fi-type" v-model="itemForm.type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="pendapatan">Pendapatan</option>
                            <option value="belanja">Belanja</option>
                            <option value="pembiayaan">Pembiayaan</option>
                        </select>
                    </div>
                    <div>
                        <label for="fi-cat" class="block text-sm font-medium mb-1">Bidang / Kelompok</label>
                        <input id="fi-cat" v-model="itemForm.category" type="text" required placeholder="Mis. Dana Desa, Pembangunan" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="itemForm.errors.category" class="mt-1 text-xs text-[#B91C1C]">{{ itemForm.errors.category }}</p>
                    </div>
                </div>
                <div>
                    <label for="fi-name" class="block text-sm font-medium mb-1">Uraian Pos</label>
                    <input id="fi-name" v-model="itemForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="itemForm.errors.name" class="mt-1 text-xs text-[#B91C1C]">{{ itemForm.errors.name }}</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fi-budget" class="block text-sm font-medium mb-1">Anggaran (Rp)</label>
                        <input id="fi-budget" v-model.number="itemForm.budget_amount" type="number" min="0" step="1" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="itemForm.errors.budget_amount" class="mt-1 text-xs text-[#B91C1C]">{{ itemForm.errors.budget_amount }}</p>
                    </div>
                    <div>
                        <label for="fi-real" class="block text-sm font-medium mb-1">Realisasi (Rp)</label>
                        <input id="fi-real" v-model.number="itemForm.realization_amount" type="number" min="0" step="1" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="itemForm.errors.realization_amount" class="mt-1 text-xs text-[#B91C1C]">{{ itemForm.errors.realization_amount }}</p>
                    </div>
                </div>
                <div>
                    <label for="fi-notes" class="block text-sm font-medium mb-1">Catatan (opsional)</label>
                    <textarea id="fi-notes" v-model="itemForm.notes" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="itemModalOpen = false">Batal</button>
                    <button type="submit" :disabled="itemForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ itemForm.processing ? 'Menyimpan...' : 'Simpan Pos' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="docModalOpen" title="Unggah Dokumen APBDes (PDF)" @close="docModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitDoc">
                <div>
                    <label for="fd-title" class="block text-sm font-medium mb-1">Judul Dokumen</label>
                    <input id="fd-title" v-model="docForm.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="docForm.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ docForm.errors.title }}</p>
                </div>
                <div>
                    <label for="fd-type" class="block text-sm font-medium mb-1">Jenis Dokumen</label>
                    <select id="fd-type" v-model="docForm.document_type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                        <option value="apbdes">APBDes</option>
                        <option value="perdes">Perdes APBDes</option>
                        <option value="lpj">LPJ</option>
                        <option value="realisasi">Laporan Realisasi</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label for="fd-file" class="block text-sm font-medium mb-1">Berkas PDF (maks. 10 MB)</label>
                    <FilePicker id="fd-file" accept=".pdf,application/pdf" required button-label="Pilih Berkas PDF" @change="onDocFileChange" />
                    <p v-if="docForm.errors.file" class="mt-1 text-xs text-[#B91C1C]">{{ docForm.errors.file }}</p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="docForm.is_published" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Tampilkan di halaman publik
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="docModalOpen = false">Batal</button>
                    <button type="submit" :disabled="docForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ docForm.processing ? 'Mengunggah...' : 'Unggah Dokumen' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            :title="deleteTarget?.kind === 'item' ? 'Hapus pos anggaran?' : 'Hapus dokumen?'"
            :message="`Data '${deleteTarget?.label ?? ''}' akan dihapus permanen.`"
            confirm-label="Hapus"
            danger
            @confirm="executeDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
