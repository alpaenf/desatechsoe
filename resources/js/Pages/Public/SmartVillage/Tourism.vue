<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import type { Paginated, SharedProps } from '@/types';

interface DestItem {
    id: number;
    name: string;
    category: string;
    description: string | null;
    location: string | null;
    operating_hours: string | null;
    ticket_price: string | null;
    facilities: string | null;
    contact_info: string | null;
    photo_url: string | null;
}

const props = defineProps<{
    destinations: Paginated<DestItem>;
    categories: string[];
    filters: { kategori: string };
}>();

const page = usePage<SharedProps>();
const kategori = ref(props.filters.kategori);
const selectedDest = ref<DestItem | null>(null);

const reserveForm = useForm({
    visitor_name: '',
    visitor_phone: '',
    visit_date: new Date().toISOString().slice(0, 10),
    visitor_count: 1,
    notes: '',
});

function applyFilter() {
    router.get('/wisata', { kategori: kategori.value || undefined }, { preserveState: true, replace: true });
}

function openReserve(dest: DestItem) {
    selectedDest.value = dest;
    reserveForm.clearErrors();
}

function submitReserve() {
    if (!selectedDest.value) return;
    reserveForm.post(`/wisata/${selectedDest.value.id}/reservasi`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedDest.value = null;
            reserveForm.reset();
        },
    });
}
</script>

<template>
    <PublicLayout title="Wisata & Potensi Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-8">
            <header class="pb-6 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Wisata & Potensi Desa</h1>
                    <p class="mt-2 text-base text-[#475569]">Informasi destinasi lokal, fasilitas pendukung, jam operasional, dan reservasi kunjungan.</p>
                </div>
                <select v-if="categories.length > 0" v-model="kategori" aria-label="Filter kategori wisata" class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                    <option value="">Semua Kategori</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
            </header>

            <p v-if="page.props.flash.success" class="rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>

            <div v-if="destinations.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <article v-for="d in destinations.data" :key="d.id" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col">
                    <img v-if="d.photo_url" :src="d.photo_url" :alt="d.name" width="480" height="300" loading="lazy" class="w-full aspect-[16/10] object-cover bg-[#F1F5F9]" />
                    <div class="p-5 flex-1 flex flex-col gap-2">
                        <div>
                            <StatusBadge :label="d.category" tone="warning" />
                        </div>
                        <h2 class="text-lg font-bold text-[#0F172A]">{{ d.name }}</h2>
                        <p v-if="d.description" class="text-sm text-[#475569]">{{ d.description }}</p>
                        <dl class="mt-auto pt-3 border-t border-[#E2E8F0] space-y-1 text-xs text-[#475569]">
                            <div v-if="d.location"><dt class="inline font-semibold text-[#0F172A]">Lokasi: </dt><dd class="inline">{{ d.location }}</dd></div>
                            <div v-if="d.ticket_price"><dt class="inline font-semibold text-[#0F172A]">Tiket: </dt><dd class="inline">{{ d.ticket_price }}</dd></div>
                            <div v-if="d.operating_hours"><dt class="inline font-semibold text-[#0F172A]">Jam buka: </dt><dd class="inline">{{ d.operating_hours }}</dd></div>
                            <div v-if="d.facilities"><dt class="inline font-semibold text-[#0F172A]">Fasilitas: </dt><dd class="inline">{{ d.facilities }}</dd></div>
                            <div v-if="d.contact_info"><dt class="inline font-semibold text-[#0F172A]">Kontak: </dt><dd class="inline">{{ d.contact_info }}</dd></div>
                        </dl>
                        <button type="button" class="mt-3 min-h-[40px] w-full rounded-lg bg-[#173B70] text-white text-sm font-medium hover:bg-[#0F2A52]" @click="openReserve(d)">
                            Ajukan Reservasi Kunjungan
                        </button>
                    </div>
                </article>
            </div>
            <EmptyState v-else title="Belum ada destinasi wisata" description="Informasi potensi wisata desa akan ditampilkan setelah dipublikasikan pemerintah desa." />
            <Pagination :links="destinations.links" :from="destinations.from" :to="destinations.to" :total="destinations.total" />
        </div>

        <ModalDialog :open="Boolean(selectedDest)" :title="`Reservasi: ${selectedDest?.name ?? ''}`" @close="selectedDest = null">
            <form class="space-y-4" @submit.prevent="submitReserve">
                <div>
                    <label for="rv-name" class="block text-sm font-medium mb-1">Nama Pengunjung / Rombongan</label>
                    <input id="rv-name" v-model="reserveForm.visitor_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="rv-phone" class="block text-sm font-medium mb-1">No. Telepon / WA</label>
                    <input id="rv-phone" v-model="reserveForm.visitor_phone" type="tel" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="rv-date" class="block text-sm font-medium mb-1">Tanggal Kunjungan</label>
                        <input id="rv-date" v-model="reserveForm.visit_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="rv-count" class="block text-sm font-medium mb-1">Jumlah Pengunjung</label>
                        <input id="rv-count" v-model.number="reserveForm.visitor_count" type="number" min="1" max="500" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="rv-notes" class="block text-sm font-medium mb-1">Catatan (opsional)</label>
                    <textarea id="rv-notes" v-model="reserveForm.notes" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <p class="text-xs text-[#64748B]">Konfirmasi jadwal dan pembayaran dilakukan langsung bersama pengelola wisata (tanpa pembayaran online).</p>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="selectedDest = null">Batal</button>
                    <button type="submit" :disabled="reserveForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#173B70] text-white text-sm font-medium">Kirim Reservasi</button>
                </div>
            </form>
        </ModalDialog>
    </PublicLayout>
</template>
