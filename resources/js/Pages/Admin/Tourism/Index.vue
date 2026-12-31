<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

interface DestItem {
    id: number;
    name: string;
    category: string;
    location: string | null;
    ticket_price: string | null;
    is_published: boolean;
}

interface ReservationItem {
    id: number;
    reservation_code: string;
    visitor_name: string;
    visitor_phone: string;
    visit_date: string;
    visitor_count: number;
    status: string;
    destination?: { id: number; name: string } | null;
}

defineProps<{
    destinations: Paginated<DestItem>;
    reservations: Paginated<ReservationItem>;
}>();

const tab = ref<'destinations' | 'reservations'>('destinations');
const createOpen = ref(false);
const deleteTarget = ref<DestItem | null>(null);

function resStatusLabel(s: string): string {
    return ({ pending: 'Menunggu', confirmed: 'Dikonfirmasi', cancelled: 'Dibatalkan', completed: 'Selesai' } as Record<string, string>)[s] ?? s;
}

function updateResStatus(id: number, status: string) {
    router.patch(`/admin/tourism/reservations/${id}`, { status }, { preserveScroll: true });
}

const form = useForm({
    name: '',
    category: 'Alam',
    description: '',
    location: '',
    operating_hours: '',
    ticket_price: '',
    facilities: '',
    contact_info: '',
    manager_name: '',
    latitude: '' as string | number,
    longitude: '' as string | number,
    is_published: true,
    photo: null as File | null,
});

function setFile(files: File[]) {
    form.photo = files[0] ?? null;
}

function submit() {
    form.post('/admin/tourism', {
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
    router.delete(`/admin/tourism/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Wisata & Potensi Desa" subtitle="Kelola direktori destinasi wisata, fasilitas, harga tiket, dan koordinat peta">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab wisata">
                    <button type="button" role="tab" :aria-selected="tab === 'destinations'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'destinations' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'destinations'">
                        Destinasi ({{ destinations.total }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'reservations'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'reservations' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'reservations'">
                        Reservasi ({{ reservations.total }})
                    </button>
                </div>

                <button v-if="tab === 'destinations'" type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="createOpen = true">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Tambah Destinasi
                </button>
            </div>

            <template v-if="tab === 'destinations'">
            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="destinations.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Destinasi</th>
                                <th class="py-3 px-4 font-semibold">Kategori</th>
                                <th class="py-3 px-4 font-semibold">Lokasi</th>
                                <th class="py-3 px-4 font-semibold">Tiket</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="d in destinations.data" :key="d.id">
                                <td class="py-3 px-4 font-medium text-[#0F172A]">{{ d.name }}</td>
                                <td class="py-3 px-4 text-[#475569]">{{ d.category }}</td>
                                <td class="py-3 px-4 text-[#334155]">{{ d.location || '-' }}</td>
                                <td class="py-3 px-4 text-[#334155]">{{ d.ticket_price || '-' }}</td>
                                <td class="py-3 px-4"><StatusBadge :label="d.is_published ? 'Publik' : 'Draft'" :tone="d.is_published ? 'success' : 'neutral'" /></td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${d.name}`" @click="deleteTarget = d">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada destinasi wisata" description="Tambahkan destinasi atau potensi wisata lokal desa untuk dipublikasikan." />
                </div>
            </section>
            <Pagination :links="destinations.links" :from="destinations.from" :to="destinations.to" :total="destinations.total" />
            </template>

            <template v-else>
                <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div v-if="reservations.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Kode & Pengunjung</th>
                                    <th class="py-3 px-4 font-semibold">Destinasi</th>
                                    <th class="py-3 px-4 font-semibold">Tanggal</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                    <th class="py-3 px-4 font-semibold text-right">Ubah Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="r in reservations.data" :key="r.id">
                                    <td class="py-3 px-4">
                                        <p class="font-semibold text-[#0F172A]">{{ r.reservation_code }}</p>
                                        <p class="text-xs text-[#64748B]">{{ r.visitor_name }} ({{ r.visitor_phone }}) · {{ r.visitor_count }} orang</p>
                                    </td>
                                    <td class="py-3 px-4 text-[#334155]">{{ r.destination?.name || '-' }}</td>
                                    <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(r.visit_date) }}</td>
                                    <td class="py-3 px-4"><StatusBadge :label="resStatusLabel(r.status)" :tone="r.status === 'confirmed' || r.status === 'completed' ? 'success' : r.status === 'cancelled' ? 'danger' : 'warning'" /></td>
                                    <td class="py-3 px-4 text-right">
                                        <select :value="r.status" :aria-label="`Ubah status reservasi ${r.reservation_code}`" class="min-h-[36px] rounded-lg border border-[#CBD5E1] bg-white px-2 text-xs" @change="updateResStatus(r.id, ($event.target as HTMLSelectElement).value)">
                                            <option value="pending">Menunggu</option>
                                            <option value="confirmed">Dikonfirmasi</option>
                                            <option value="completed">Selesai</option>
                                            <option value="cancelled">Dibatalkan</option>
                                        </select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6"><EmptyState title="Belum ada reservasi wisata" description="Permintaan reservasi kunjungan dari halaman publik wisata akan tampil di sini." /></div>
                </section>
                <Pagination :links="reservations.links" :from="reservations.from" :to="reservations.to" :total="reservations.total" />
            </template>
        </div>

        <ModalDialog :open="createOpen" title="Tambah Destinasi Wisata" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tr-name" class="block text-sm font-medium mb-1">Nama Destinasi</label>
                        <input id="tr-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="tr-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <input id="tr-cat" v-model="form.category" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="tr-desc" class="block text-sm font-medium mb-1">Deskripsi</label>
                    <textarea id="tr-desc" v-model="form.description" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tr-loc" class="block text-sm font-medium mb-1">Lokasi</label>
                        <input id="tr-loc" v-model="form.location" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="tr-ticket" class="block text-sm font-medium mb-1">Harga Tiket</label>
                        <input id="tr-ticket" v-model="form.ticket_price" type="text" placeholder="Gratis / Rp 5.000" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tr-lat" class="block text-sm font-medium mb-1">Latitude (opsional)</label>
                        <input id="tr-lat" v-model="form.latitude" type="number" step="any" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="tr-lng" class="block text-sm font-medium mb-1">Longitude (opsional)</label>
                        <input id="tr-lng" v-model="form.longitude" type="number" step="any" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="tr-photo" class="block text-sm font-medium mb-1">Foto (opsional)</label>
                    <FilePicker id="tr-photo" accept="image/*" button-label="Pilih Foto Destinasi" @change="setFile" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Destinasi</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus destinasi?" :message="`Destinasi '${deleteTarget?.name ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
