<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

interface JobItem {
    id: number;
    kind: 'lowongan' | 'pelatihan';
    title: string;
    organizer: string;
    location: string | null;
    quota: number | null;
    deadline: string | null;
    status: 'open' | 'closed';
}

defineProps<{
    jobs: Paginated<JobItem>;
}>();

const createOpen = ref(false);
const deleteTarget = ref<JobItem | null>(null);

const form = useForm({
    kind: 'lowongan' as 'lowongan' | 'pelatihan',
    title: '',
    organizer: '',
    location: '',
    requirements: '',
    contact_info: '',
    quota: '' as string | number,
    deadline: '',
    status: 'open' as 'open' | 'closed',
    is_published: true,
});

function submit() {
    form.post('/admin/jobs', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

function toggleStatus(job: JobItem) {
    router.patch(`/admin/jobs/${job.id}/toggle`, {}, { preserveScroll: true });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/jobs/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Lowongan Kerja & Pelatihan" subtitle="Kelola informasi kesempatan kerja dan jadwal pelatihan keterampilan warga">
        <div class="space-y-6">
            <div class="flex justify-end">
                <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="createOpen = true">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Informasi
                </button>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="jobs.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Judul & Penyelenggara</th>
                                <th class="py-3 px-4 font-semibold">Jenis</th>
                                <th class="py-3 px-4 font-semibold">Batas</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="j in jobs.data" :key="j.id">
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ j.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ j.organizer }}<span v-if="j.location"> · {{ j.location }}</span></p>
                                </td>
                                <td class="py-3 px-4"><StatusBadge :label="j.kind === 'lowongan' ? 'Lowongan' : 'Pelatihan'" tone="info" /></td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(j.deadline) }}</td>
                                <td class="py-3 px-4"><StatusBadge :label="j.status === 'open' ? 'Dibuka' : 'Ditutup'" :tone="j.status === 'open' ? 'success' : 'neutral'" /></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" class="min-h-[34px] px-2.5 rounded-lg border border-[#CBD5E1] text-xs font-medium" @click="toggleStatus(j)">
                                            {{ j.status === 'open' ? 'Tutup' : 'Buka' }}
                                        </button>
                                        <button type="button" class="min-w-[34px] min-h-[34px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${j.title}`" @click="deleteTarget = j">
                                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada lowongan atau pelatihan" description="Tambahkan informasi kerja atau jadwal pelatihan bagi masyarakat desa." />
                </div>
            </section>
            <Pagination :links="jobs.links" :from="jobs.from" :to="jobs.to" :total="jobs.total" />
        </div>

        <ModalDialog :open="createOpen" title="Tambah Lowongan / Pelatihan" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="jb-kind" class="block text-sm font-medium mb-1">Jenis</label>
                        <select id="jb-kind" v-model="form.kind" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="lowongan">Lowongan Kerja</option>
                            <option value="pelatihan">Pelatihan</option>
                        </select>
                    </div>
                    <div>
                        <label for="jb-dl" class="block text-sm font-medium mb-1">Batas Pendaftaran</label>
                        <input id="jb-dl" v-model="form.deadline" type="date" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="jb-title" class="block text-sm font-medium mb-1">Judul</label>
                    <input id="jb-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="jb-org" class="block text-sm font-medium mb-1">Perusahaan / Penyelenggara</label>
                        <input id="jb-org" v-model="form.organizer" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="jb-loc" class="block text-sm font-medium mb-1">Lokasi</label>
                        <input id="jb-loc" v-model="form.location" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="jb-req" class="block text-sm font-medium mb-1">Persyaratan</label>
                    <textarea id="jb-req" v-model="form.requirements" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="jb-contact" class="block text-sm font-medium mb-1">Kontak / Cara Daftar</label>
                        <input id="jb-contact" v-model="form.contact_info" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="jb-quota" class="block text-sm font-medium mb-1">Kuota (opsional)</label>
                        <input id="jb-quota" v-model="form.quota" type="number" min="1" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus informasi?" :message="`Data '${deleteTarget?.title ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
