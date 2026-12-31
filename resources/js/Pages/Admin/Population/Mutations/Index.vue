<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { formatDate, hasPermission, mutationTypeLabel } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

interface MutationRow {
    id: number;
    registration_number: string;
    mutation_type: string;
    event_date: string;
    resident_name_snapshot: string;
    resident_nik_snapshot: string | null;
    notes: string | null;
    verification_status: string;
    recorder?: { name: string } | null;
}

const props = defineProps<{
    mutations: Paginated<MutationRow>;
    residents: Array<{ id: number; name: string; nik: string; status: string }>;
    filters: { type: string };
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'mutations.manage'));
const modalOpen = ref(false);

const form = useForm({
    resident_id: '' as string | number,
    mutation_type: 'datang',
    event_date: new Date().toISOString().slice(0, 10),
    resident_name_snapshot: '',
    resident_nik_snapshot: '',
    notes: '',
});

function onSelectResident() {
    const found = props.residents.find((r) => String(r.id) === String(form.resident_id));
    if (found) {
        form.resident_name_snapshot = found.name;
        form.resident_nik_snapshot = found.nik;
    }
}

function submit() {
    form.post('/admin/mutations', {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset('resident_id', 'resident_name_snapshot', 'resident_nik_snapshot', 'notes');
        },
    });
}

function verify(id: number) {
    router.patch(`/admin/mutations/${id}/verify`);
}
</script>

<template>
    <AdminLayout title="Mutasi Penduduk" subtitle="Catat kelahiran, kematian, kedatangan, perpindahan, dan perubahan data penduduk.">
        <template v-if="canManage" #actions>
            <button type="button" class="min-h-[40px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="modalOpen = true">
                Catat Mutasi
            </button>
        </template>

        <div v-if="mutations.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">No. Registrasi</th>
                            <th class="py-3 px-4 font-semibold">Penduduk</th>
                            <th class="py-3 px-4 font-semibold">Jenis</th>
                            <th class="py-3 px-4 font-semibold">Tanggal Kejadian</th>
                            <th class="py-3 px-4 font-semibold">Verifikasi</th>
                            <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="m in mutations.data" :key="m.id">
                            <td class="py-3.5 px-4 text-xs font-medium text-[#0F172A]">{{ m.registration_number }}</td>
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ m.resident_name_snapshot }}</td>
                            <td class="py-3.5 px-4"><StatusBadge :label="mutationTypeLabel(m.mutation_type)" tone="info" /></td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ formatDate(m.event_date) }}</td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="m.verification_status === 'terverifikasi' ? 'Terverifikasi' : 'Tercatat'" :tone="m.verification_status === 'terverifikasi' ? 'success' : 'warning'" />
                            </td>
                            <td v-if="canManage" class="py-3.5 px-4 text-right">
                                <button v-if="m.verification_status !== 'terverifikasi'" type="button" class="min-h-[34px] px-3 rounded-lg bg-[#EFF6FF] text-[#1D4ED8] text-xs font-semibold" @click="verify(m.id)">
                                    Verifikasi
                                </button>
                                <span v-else class="text-xs text-[#64748B]">Selesai</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada catatan mutasi" description="Catat peristiwa kelahiran, kematian, datang, atau pindah untuk memperbarui riwayat kependudukan." />
        <Pagination :links="mutations.links" :from="mutations.from" :to="mutations.to" :total="mutations.total" />

        <ModalDialog :open="modalOpen" title="Catat Mutasi Penduduk" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="mt-type" class="block text-sm font-medium mb-1">Jenis Mutasi</label>
                    <select id="mt-type" v-model="form.mutation_type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                        <option value="lahir">Kelahiran</option>
                        <option value="meninggal">Kematian</option>
                        <option value="datang">Penduduk Datang</option>
                        <option value="pindah">Penduduk Pindah</option>
                        <option value="perubahan_data">Perubahan Data</option>
                    </select>
                </div>
                <div v-if="residents.length > 0">
                    <label for="mt-res" class="block text-sm font-medium mb-1">Pilih Penduduk Terdaftar (opsional)</label>
                    <select id="mt-res" v-model="form.resident_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white" @change="onSelectResident">
                        <option value="">Isi manual...</option>
                        <option v-for="r in residents" :key="r.id" :value="r.id">{{ r.name }} ({{ r.status }})</option>
                    </select>
                </div>
                <div>
                    <label for="mt-name" class="block text-sm font-medium mb-1">Nama Penduduk</label>
                    <input id="mt-name" v-model="form.resident_name_snapshot" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="mt-date" class="block text-sm font-medium mb-1">Tanggal Kejadian</label>
                    <input id="mt-date" v-model="form.event_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="mt-notes" class="block text-sm font-medium mb-1">Keterangan</label>
                    <textarea id="mt-notes" v-model="form.notes" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan Mutasi</button>
                </div>
            </form>
        </ModalDialog>
    </AdminLayout>
</template>
