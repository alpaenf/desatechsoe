<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2, Download } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import type { Paginated } from '@/types';

interface ProgramItem {
    id: number;
    kind: 'bantuan' | 'csr' | 'sosial';
    title: string;
    source: string | null;
    period: string | null;
    assistance_value: string | number | null;
    status: string;
    document_url: string | null;
}

defineProps<{
    programs: Paginated<ProgramItem>;
}>();

const createOpen = ref(false);
const deleteTarget = ref<ProgramItem | null>(null);

const form = useForm({
    kind: 'bantuan' as ProgramItem['kind'],
    title: '',
    source: '',
    period: '',
    target_criteria: '',
    location: '',
    assistance_value: '' as string | number,
    status: 'ongoing' as 'planned' | 'ongoing' | 'completed',
    notes: '',
    is_published: true,
    document: null as File | null,
});

function kindLabel(k: string): string {
    return ({ bantuan: 'Bantuan', csr: 'CSR', sosial: 'Sosial' } as Record<string, string>)[k] ?? k;
}

function statusLabel(s: string): string {
    return ({ planned: 'Direncanakan', ongoing: 'Berjalan', completed: 'Selesai' } as Record<string, string>)[s] ?? s;
}

function setFile(files: File[]) {
    form.document = files[0] ?? null;
}

function submit() {
    form.post('/admin/social-programs', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/social-programs/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Program Sosial & CSR" subtitle="Publikasikan informasi umum program bantuan dan CSR tanpa memuat data pribadi penerima">
        <div class="space-y-6">
            <div class="flex justify-end">
                <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="createOpen = true">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Program
                </button>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="programs.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Program & Sumber</th>
                                <th class="py-3 px-4 font-semibold">Jenis</th>
                                <th class="py-3 px-4 font-semibold">Periode</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Dokumen</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="p in programs.data" :key="p.id">
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ p.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ p.source || '-' }}</p>
                                </td>
                                <td class="py-3 px-4"><StatusBadge :label="kindLabel(p.kind)" tone="info" /></td>
                                <td class="py-3 px-4 text-xs text-[#475569]">{{ p.period || '-' }}</td>
                                <td class="py-3 px-4"><StatusBadge :label="statusLabel(p.status)" :tone="p.status === 'completed' ? 'success' : 'warning'" /></td>
                                <td class="py-3 px-4">
                                    <a v-if="p.document_url" :href="p.document_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1D4ED8] hover:underline">
                                        <Download class="w-3.5 h-3.5" aria-hidden="true" /> PDF
                                    </a>
                                    <span v-else class="text-xs text-[#64748B]">-</span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${p.title}`" @click="deleteTarget = p">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada program sosial atau CSR" description="Tambahkan ringkasan program bantuan atau CSR untuk informasi publik." />
                </div>
            </section>
            <Pagination :links="programs.links" :from="programs.from" :to="programs.to" :total="programs.total" />
        </div>

        <ModalDialog :open="createOpen" title="Tambah Program Sosial / CSR" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="sp-kind" class="block text-sm font-medium mb-1">Jenis</label>
                        <select id="sp-kind" v-model="form.kind" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="bantuan">Program Bantuan</option>
                            <option value="csr">CSR</option>
                            <option value="sosial">Kegiatan Sosial</option>
                        </select>
                    </div>
                    <div>
                        <label for="sp-status" class="block text-sm font-medium mb-1">Status</label>
                        <select id="sp-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="planned">Direncanakan</option>
                            <option value="ongoing">Berjalan</option>
                            <option value="completed">Selesai</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="sp-title" class="block text-sm font-medium mb-1">Nama Program</label>
                    <input id="sp-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="sp-src" class="block text-sm font-medium mb-1">Sumber Bantuan / Mitra</label>
                        <input id="sp-src" v-model="form.source" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="sp-period" class="block text-sm font-medium mb-1">Periode</label>
                        <input id="sp-period" v-model="form.period" type="text" placeholder="2026 / Triwulan I" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="sp-crit" class="block text-sm font-medium mb-1">Kriteria Umum Penerima</label>
                    <textarea id="sp-crit" v-model="form.target_criteria" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div>
                    <label for="sp-doc" class="block text-sm font-medium mb-1">Dokumen Pendukung PDF (opsional)</label>
                    <FilePicker id="sp-doc" accept=".pdf,application/pdf" button-label="Pilih Dokumen PDF" @change="setFile" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Program</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus program?" :message="`Program '${deleteTarget?.title ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
