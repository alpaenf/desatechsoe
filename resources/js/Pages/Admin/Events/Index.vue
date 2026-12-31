<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { eventStatusLabel, formatDate, formatTime } from '@/utils/format';
import type { Paginated, VillageEvent } from '@/types';

defineProps<{
    events: Paginated<VillageEvent>;
    filters: { status: string };
}>();

const modalOpen = ref(false);
const editing = ref<VillageEvent | null>(null);
const deleteTarget = ref<VillageEvent | null>(null);

const form = useForm({
    title: '',
    description: '',
    location: '',
    person_in_charge: '',
    start_date: '',
    end_date: '',
    start_time: '',
    end_time: '',
    status: 'upcoming',
    publish_announcement: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.status = 'upcoming';
    form.publish_announcement = true;
    modalOpen.value = true;
}

function openEdit(ev: VillageEvent) {
    editing.value = ev;
    form.title = ev.title;
    form.description = ev.description ?? '';
    form.location = ev.location;
    form.person_in_charge = ev.person_in_charge ?? '';
    form.start_date = ev.start_date.slice(0, 10);
    form.end_date = ev.end_date ? ev.end_date.slice(0, 10) : '';
    form.start_time = ev.start_time ? ev.start_time.slice(0, 5) : '';
    form.end_time = ev.end_time ? ev.end_time.slice(0, 5) : '';
    form.status = ev.status;
    form.publish_announcement = ev.status === 'upcoming' || ev.status === 'ongoing';
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/events/${editing.value.id}`, { onSuccess: () => { modalOpen.value = false; } });
    } else {
        form.post('/admin/events', { onSuccess: () => { modalOpen.value = false; form.reset(); } });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/events/${deleteTarget.value.id}`, { onFinish: () => { deleteTarget.value = null; } });
}
</script>

<template>
    <AdminLayout title="Agenda Kegiatan" subtitle="Jadwal kegiatan resmi pemerintah desa dan lembaga kemasyarakatan.">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Agenda
            </button>
        </template>

        <div v-if="events.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Kegiatan</th>
                            <th class="py-3 px-4 font-semibold">Tanggal & Waktu</th>
                            <th class="py-3 px-4 font-semibold">Lokasi</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="ev in events.data" :key="ev.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ ev.title }}</p>
                                <p v-if="ev.person_in_charge" class="text-xs text-[#64748B]">PJ: {{ ev.person_in_charge }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569] whitespace-nowrap">
                                {{ formatDate(ev.start_date) }}
                                <span v-if="ev.start_time"> · {{ formatTime(ev.start_time) }} WIB</span>
                            </td>
                            <td class="py-3.5 px-4 text-[#475569]">{{ ev.location }}</td>
                            <td class="py-3.5 px-4">
                                <StatusBadge :label="eventStatusLabel(ev.status)" :tone="ev.status === 'ongoing' ? 'success' : ev.status === 'cancelled' ? 'danger' : 'info'" />
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="openEdit(ev)">Edit</button>
                                <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = ev">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada agenda kegiatan" description="Tambahkan jadwal kegiatan desa untuk diinformasikan ke warga." />
        <Pagination :links="events.links" :from="events.from" :to="events.to" :total="events.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Agenda' : 'Tambah Agenda'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="ev-title" class="block text-sm font-medium mb-1">Nama Kegiatan</label>
                    <input id="ev-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="ev-loc" class="block text-sm font-medium mb-1">Lokasi</label>
                        <input id="ev-loc" v-model="form.location" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ev-pic" class="block text-sm font-medium mb-1">Penanggung Jawab</label>
                        <input id="ev-pic" v-model="form.person_in_charge" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ev-sdate" class="block text-sm font-medium mb-1">Tanggal Mulai</label>
                        <input id="ev-sdate" v-model="form.start_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ev-edate" class="block text-sm font-medium mb-1">Tanggal Selesai</label>
                        <input id="ev-edate" v-model="form.end_date" type="date" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ev-stime" class="block text-sm font-medium mb-1">Jam Mulai</label>
                        <input id="ev-stime" v-model="form.start_time" type="time" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ev-status" class="block text-sm font-medium mb-1">Status</label>
                        <select id="ev-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="upcoming">Akan Datang</option>
                            <option value="ongoing">Berlangsung</option>
                            <option value="completed">Selesai</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="ev-desc" class="block text-sm font-medium mb-1">Deskripsi</label>
                    <textarea id="ev-desc" v-model="form.description" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="flex items-center gap-2 text-sm text-[#0F172A]">
                    <input v-model="form.publish_announcement" type="checkbox" class="w-4 h-4 accent-[#173B70]" />
                    <span>Tayangkan juga di halaman Pengumuman (selama status aktif)</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Agenda" :message="`Hapus agenda '${deleteTarget?.title ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
