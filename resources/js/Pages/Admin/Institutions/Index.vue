<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import type { Institution, Paginated } from '@/types';

defineProps<{
    institutions: Paginated<Institution>;
}>();

const modalOpen = ref(false);
const editing = ref<Institution | null>(null);
const deleteTarget = ref<Institution | null>(null);

const form = useForm({
    name: '',
    acronym: '',
    type: 'lpmd',
    head_name: '',
    member_count: '' as string | number,
    description: '',
    work_program: '',
    contact_info: '',
    is_active: true,
    sort_order: 0,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.type = 'lpmd';
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(item: Institution) {
    editing.value = item;
    form.name = item.name;
    form.acronym = item.acronym ?? '';
    form.type = item.type;
    form.head_name = item.head_name ?? '';
    form.member_count = item.member_count ?? '';
    form.description = item.description ?? '';
    form.work_program = item.work_program ?? '';
    form.contact_info = item.contact_info ?? '';
    form.is_active = item.is_active;
    form.sort_order = item.sort_order;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/institutions/${editing.value.id}`, { onSuccess: () => { modalOpen.value = false; } });
    } else {
        form.post('/admin/institutions', { onSuccess: () => { modalOpen.value = false; form.reset(); } });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/institutions/${deleteTarget.value.id}`, { onFinish: () => { deleteTarget.value = null; } });
}
</script>

<template>
    <AdminLayout title="Lembaga Kemasyarakatan" subtitle="Kelola BPD, LPMD, PKK, Karang Taruna, Poktan, dan lembaga desa lainnya.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Lembaga
            </button>
        </template>

        <div v-if="institutions.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Nama Lembaga</th>
                            <th class="py-3 px-4 font-semibold">Ketua</th>
                            <th class="py-3 px-4 font-semibold">Anggota</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="inst in institutions.data" :key="inst.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ inst.name }}</p>
                                <p v-if="inst.acronym" class="text-xs text-[#64748B]">{{ inst.acronym }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-[#475569]">{{ inst.head_name || '-' }}</td>
                            <td class="py-3.5 px-4 text-[#475569]">{{ inst.member_count ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="inst.is_active ? 'Aktif' : 'Nonaktif'" :tone="inst.is_active ? 'success' : 'neutral'" />
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="openEdit(inst)">Edit</button>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = inst">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada lembaga desa" description="Tambahkan data lembaga kemasyarakatan yang aktif di desa." />
        <Pagination :links="institutions.links" :from="institutions.from" :to="institutions.to" :total="institutions.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Lembaga' : 'Tambah Lembaga Desa'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="in-name" class="block text-sm font-medium mb-1">Nama Lembaga</label>
                        <input id="in-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="in-acr" class="block text-sm font-medium mb-1">Singkatan</label>
                        <input id="in-acr" v-model="form.acronym" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="in-type" class="block text-sm font-medium mb-1">Jenis Lembaga</label>
                        <select id="in-type" v-model="form.type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="bpd">BPD</option>
                            <option value="lpmd">LPMD</option>
                            <option value="pkk">PKK</option>
                            <option value="karang_taruna">Karang Taruna</option>
                            <option value="rt_rw">RT/RW</option>
                            <option value="posyandu">Posyandu</option>
                            <option value="linmas">Linmas</option>
                            <option value="poktan">Kelompok Tani</option>
                            <option value="kwt">Kelompok Wanita Tani</option>
                            <option value="pokdarwis">Pokdarwis</option>
                            <option value="adat">Lembaga Adat</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label for="in-head" class="block text-sm font-medium mb-1">Nama Ketua</label>
                        <input id="in-head" v-model="form.head_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="in-mem" class="block text-sm font-medium mb-1">Jumlah Anggota</label>
                        <input id="in-mem" v-model="form.member_count" type="number" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="in-contact" class="block text-sm font-medium mb-1">Kontak</label>
                        <input id="in-contact" v-model="form.contact_info" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="in-desc" class="block text-sm font-medium mb-1">Deskripsi</label>
                    <textarea id="in-desc" v-model="form.description" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div>
                    <label for="in-prog" class="block text-sm font-medium mb-1">Program Kerja</label>
                    <textarea id="in-prog" v-model="form.work_program" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                    <span>Aktif</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Lembaga" :message="`Hapus lembaga '${deleteTarget?.name ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
