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
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

interface LegalDoc {
    id: number;
    type: 'perdes' | 'perkades' | 'sk_kades';
    number: string;
    year: number;
    title: string;
    summary: string | null;
    status: 'berlaku' | 'dicabut';
    enacted_date: string | null;
    is_published: boolean;
    file_url: string | null;
}

defineProps<{
    documents: Paginated<LegalDoc>;
}>();

const createOpen = ref(false);
const deleteTarget = ref<LegalDoc | null>(null);

const form = useForm({
    type: 'perdes' as LegalDoc['type'],
    number: '',
    year: new Date().getFullYear(),
    title: '',
    summary: '',
    status: 'berlaku' as LegalDoc['status'],
    enacted_date: '',
    is_published: true,
    file: null as File | null,
});

function typeLabel(t: string): string {
    const map: Record<string, string> = {
        perdes: 'Perdes',
        perkades: 'Perkades',
        sk_kades: 'SK Kepala Desa',
    };
    return map[t] ?? t;
}

function onFileChange(files: File[]) {
    form.file = files[0] ?? null;
}

function submit() {
    form.post('/admin/legal-documents', {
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
    router.delete(`/admin/legal-documents/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="JDIH Desa"
        subtitle="Kelola Peraturan Desa (Perdes), Peraturan Kepala Desa (Perkades), dan SK Kepala Desa"
    >
        <div class="space-y-6">
            <div class="flex justify-end">
                <button
                    type="button"
                    class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5"
                    @click="createOpen = true"
                >
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Produk Hukum
                </button>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="documents.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Jenis & Nomor</th>
                                <th class="py-3 px-4 font-semibold">Judul</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Ditetapkan</th>
                                <th class="py-3 px-4 font-semibold">Berkas</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="doc in documents.data" :key="doc.id">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <p class="font-semibold text-[#173B70]">{{ typeLabel(doc.type) }}</p>
                                    <p class="text-xs text-[#64748B]">No. {{ doc.number }} Tahun {{ doc.year }}</p>
                                </td>
                                <td class="py-3 px-4 max-w-md">
                                    <p class="font-medium text-[#0F172A]">{{ doc.title }}</p>
                                    <p v-if="doc.summary" class="text-xs text-[#64748B] mt-0.5 line-clamp-2">{{ doc.summary }}</p>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <StatusBadge
                                        :label="doc.status === 'berlaku' ? 'Berlaku' : 'Dicabut'"
                                        :tone="doc.status === 'berlaku' ? 'success' : 'danger'"
                                    />
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    {{ formatDate(doc.enacted_date) }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a
                                        v-if="doc.file_url"
                                        :href="doc.file_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-[#1D4ED8] hover:underline"
                                    >
                                        <Download class="w-3.5 h-3.5" aria-hidden="true" /> PDF
                                    </a>
                                    <span v-else class="text-xs text-[#64748B]">-</span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                        :aria-label="`Hapus ${doc.title}`"
                                        @click="deleteTarget = doc"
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
                        title="Belum ada produk hukum"
                        description="Tambahkan dokumen Perdes, Perkades, atau SK Kepala Desa untuk ditampilkan pada halaman JDIH."
                    />
                </div>
            </section>

            <Pagination :links="documents.links" :from="documents.from" :to="documents.to" :total="documents.total" />
        </div>

        <ModalDialog :open="createOpen" title="Tambah Produk Hukum JDIH" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="ld-type" class="block text-sm font-medium mb-1">Jenis</label>
                        <select id="ld-type" v-model="form.type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="perdes">Perdes</option>
                            <option value="perkades">Perkades</option>
                            <option value="sk_kades">SK Kepala Desa</option>
                        </select>
                    </div>
                    <div>
                        <label for="ld-number" class="block text-sm font-medium mb-1">Nomor</label>
                        <input id="ld-number" v-model="form.number" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="form.errors.number" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.number }}</p>
                    </div>
                    <div>
                        <label for="ld-year" class="block text-sm font-medium mb-1">Tahun</label>
                        <input id="ld-year" v-model.number="form.year" type="number" min="1990" max="2100" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ld-title" class="block text-sm font-medium mb-1">Tentang / Judul</label>
                    <input id="ld-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.title }}</p>
                </div>
                <div>
                    <label for="ld-summary" class="block text-sm font-medium mb-1">Ringkasan (opsional)</label>
                    <textarea id="ld-summary" v-model="form.summary" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="ld-status" class="block text-sm font-medium mb-1">Status Hukum</label>
                        <select id="ld-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="berlaku">Berlaku</option>
                            <option value="dicabut">Dicabut</option>
                        </select>
                    </div>
                    <div>
                        <label for="ld-date" class="block text-sm font-medium mb-1">Tanggal Ditetapkan</label>
                        <input id="ld-date" v-model="form.enacted_date" type="date" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ld-file" class="block text-sm font-medium mb-1">Berkas PDF (opsional, maks. 10 MB)</label>
                    <FilePicker id="ld-file" accept=".pdf,application/pdf" button-label="Pilih Berkas PDF" @change="onFileChange" />
                    <p v-if="form.errors.file" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.file }}</p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="form.is_published" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Publikasikan di halaman JDIH
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Produk Hukum' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus produk hukum?"
            :message="`Dokumen '${deleteTarget?.title ?? ''}' akan dihapus permanen.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
