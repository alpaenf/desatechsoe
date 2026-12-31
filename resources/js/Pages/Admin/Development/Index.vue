<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Pencil, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { hasPermission } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

interface ProjectItem {
    id: number;
    dusun_id: number | null;
    plan_type: 'rpjmdes' | 'rkpdes' | 'usulan' | 'fisik';
    title: string;
    sector: string;
    fiscal_year: number;
    location: string | null;
    person_in_charge: string | null;
    budget_amount: string | number;
    funding_source: string | null;
    target_output: string | null;
    realization_output: string | null;
    progress_percent: number;
    status: 'planned' | 'ongoing' | 'completed' | 'cancelled';
    latitude: number | null;
    longitude: number | null;
    is_published: boolean;
    dusun?: { id: number; name: string } | null;
}

defineProps<{
    projects: Paginated<ProjectItem>;
    dusuns: Array<{ id: number; name: string }>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'development.manage'));

const modalOpen = ref(false);
const editing = ref<ProjectItem | null>(null);
const deleteTarget = ref<ProjectItem | null>(null);

const form = useForm({
    dusun_id: '' as string | number,
    plan_type: 'fisik' as ProjectItem['plan_type'],
    title: '',
    sector: '',
    fiscal_year: new Date().getFullYear(),
    location: '',
    person_in_charge: '',
    budget_amount: 0,
    funding_source: '',
    target_output: '',
    realization_output: '',
    progress_percent: 0,
    status: 'planned' as ProjectItem['status'],
    latitude: '' as string | number,
    longitude: '' as string | number,
    is_published: true,
    photo_before: null as File | null,
    photo_process: null as File | null,
    photo_after: null as File | null,
});

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
}

function statusLabel(s: string): string {
    return ({ planned: 'Direncanakan', ongoing: 'Berjalan', completed: 'Selesai', cancelled: 'Dibatalkan' } as Record<string, string>)[s] ?? s;
}

function statusTone(s: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (s === 'completed') return 'success';
    if (s === 'ongoing') return 'info';
    if (s === 'cancelled') return 'danger';
    return 'warning';
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(p: ProjectItem) {
    editing.value = p;
    form.clearErrors();
    form.dusun_id = p.dusun_id ?? '';
    form.plan_type = p.plan_type;
    form.title = p.title;
    form.sector = p.sector;
    form.fiscal_year = p.fiscal_year;
    form.location = p.location ?? '';
    form.person_in_charge = p.person_in_charge ?? '';
    form.budget_amount = Number(p.budget_amount);
    form.funding_source = p.funding_source ?? '';
    form.target_output = p.target_output ?? '';
    form.realization_output = p.realization_output ?? '';
    form.progress_percent = p.progress_percent;
    form.status = p.status;
    form.latitude = p.latitude ?? '';
    form.longitude = p.longitude ?? '';
    form.is_published = p.is_published;
    form.photo_before = null;
    form.photo_process = null;
    form.photo_after = null;
    modalOpen.value = true;
}

function setFile(field: 'photo_before' | 'photo_process' | 'photo_after', files: File[]) {
    form[field] = files[0] ?? null;
}

function submit() {
    if (editing.value) {
        form.post(`/admin/development/${editing.value.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/development', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/development/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Pembangunan Desa"
        subtitle="Kelola RPJMDes, RKPDes, usulan, dan monitoring progres fisik serta foto kegiatan"
    >
        <div class="space-y-6">
            <div v-if="canManage" class="flex justify-end">
                <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="openCreate">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Kegiatan
                </button>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="projects.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Kegiatan & Bidang</th>
                                <th class="py-3 px-4 font-semibold">Tahun</th>
                                <th class="py-3 px-4 font-semibold text-right">Anggaran</th>
                                <th class="py-3 px-4 font-semibold">Progres</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="p in projects.data" :key="p.id">
                                <td class="py-3 px-4 max-w-md">
                                    <p class="font-medium text-[#0F172A]">{{ p.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ p.sector }} · {{ p.plan_type.toUpperCase() }}<span v-if="p.dusun"> · {{ p.dusun.name }}</span></p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-[#334155]">{{ p.fiscal_year }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap font-semibold text-[#0F172A]">{{ rupiah(p.budget_amount) }}</td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-20 h-2 rounded-full bg-[#E2E8F0] overflow-hidden">
                                            <div class="h-full bg-[#2563EB]" :style="{ width: `${Math.min(100, Math.max(0, p.progress_percent))}%` }" />
                                        </div>
                                        <span class="text-xs font-semibold text-[#0F172A]">{{ p.progress_percent }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge :label="statusLabel(p.status)" :tone="statusTone(p.status)" />
                                </td>
                                <td v-if="canManage" class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1">
                                        <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#475569] hover:bg-[#F1F5F9]" :aria-label="`Edit ${p.title}`" @click="openEdit(p)">
                                            <Pencil class="w-4 h-4" aria-hidden="true" />
                                        </button>
                                        <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${p.title}`" @click="deleteTarget = p">
                                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada kegiatan pembangunan" description="Tambahkan perencanaan atau proyek pembangunan untuk memantau progres dan memublikasikannya." />
                </div>
            </section>
            <Pagination :links="projects.links" :from="projects.from" :to="projects.to" :total="projects.total" />
        </div>

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Kegiatan Pembangunan' : 'Tambah Kegiatan Pembangunan'" max-width="2xl" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="dv-type" class="block text-sm font-medium mb-1">Jenis</label>
                        <select id="dv-type" v-model="form.plan_type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="fisik">Proyek Fisik</option>
                            <option value="rkpdes">RKPDes</option>
                            <option value="rpjmdes">RPJMDes</option>
                            <option value="usulan">Usulan</option>
                        </select>
                    </div>
                    <div>
                        <label for="dv-year" class="block text-sm font-medium mb-1">Tahun</label>
                        <input id="dv-year" v-model.number="form.fiscal_year" type="number" min="2000" max="2100" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="dv-dusun" class="block text-sm font-medium mb-1">Dusun (opsional)</label>
                        <select id="dv-dusun" v-model="form.dusun_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="">Lintas Dusun</option>
                            <option v-for="d in dusuns" :key="d.id" :value="d.id">{{ d.name }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="dv-title" class="block text-sm font-medium mb-1">Nama Kegiatan / Proyek</label>
                    <input id="dv-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.title }}</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="dv-sector" class="block text-sm font-medium mb-1">Bidang</label>
                        <input id="dv-sector" v-model="form.sector" type="text" required placeholder="Infrastruktur / Drainase / dll" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="dv-loc" class="block text-sm font-medium mb-1">Lokasi</label>
                        <input id="dv-loc" v-model="form.location" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="dv-budget" class="block text-sm font-medium mb-1">Anggaran (Rp)</label>
                        <input id="dv-budget" v-model.number="form.budget_amount" type="number" min="0" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="dv-source" class="block text-sm font-medium mb-1">Sumber Dana</label>
                        <input id="dv-source" v-model="form.funding_source" type="text" placeholder="Dana Desa / ADD / dll" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="dv-progress" class="block text-sm font-medium mb-1">Progres (%)</label>
                        <input id="dv-progress" v-model.number="form.progress_percent" type="number" min="0" max="100" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="dv-status" class="block text-sm font-medium mb-1">Status</label>
                        <select id="dv-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="planned">Direncanakan</option>
                            <option value="ongoing">Berjalan</option>
                            <option value="completed">Selesai</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="dv-lat" class="block text-sm font-medium mb-1">Latitude Peta (opsional)</label>
                        <input id="dv-lat" v-model="form.latitude" type="number" step="any" placeholder="-7.6035" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="dv-lng" class="block text-sm font-medium mb-1">Longitude Peta (opsional)</label>
                        <input id="dv-lng" v-model="form.longitude" type="number" step="any" placeholder="109.0795" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="space-y-3 text-sm rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                    <p class="text-xs font-semibold text-[#475569]">Dokumentasi Foto Kegiatan (opsional)</p>
                    <div>
                        <label for="dv-pb" class="block font-medium mb-1.5">Foto Sebelum</label>
                        <FilePicker id="dv-pb" accept="image/*" button-label="Pilih Foto Sebelum" @change="setFile('photo_before', $event)" />
                    </div>
                    <div>
                        <label for="dv-pp" class="block font-medium mb-1.5">Foto Proses</label>
                        <FilePicker id="dv-pp" accept="image/*" button-label="Pilih Foto Proses" @change="setFile('photo_process', $event)" />
                    </div>
                    <div>
                        <label for="dv-pa" class="block font-medium mb-1.5">Foto Sesudah</label>
                        <FilePicker id="dv-pa" accept="image/*" button-label="Pilih Foto Sesudah" @change="setFile('photo_after', $event)" />
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="form.is_published" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Publikasikan ke portal warga
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Kegiatan' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus kegiatan pembangunan?" :message="`Kegiatan '${deleteTarget?.title ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
