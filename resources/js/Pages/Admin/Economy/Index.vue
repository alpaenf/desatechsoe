<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

defineProps<{
    umkms: Paginated<{
        id: number;
        name: string;
        owner_name: string | null;
        category: string;
        featured_products: string | null;
        whatsapp: string | null;
        is_verified: boolean;
    }>;
    bumdesUnits: Array<{
        id: number;
        name: string;
        sector: string;
        manager_name: string | null;
        contact_phone: string | null;
        is_active: boolean;
    }>;
    commodities: Array<{
        id: number;
        name: string;
        category: string;
        unit: string;
        price: string | number;
        source: string | null;
        recorded_at: string;
    }>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'economy.manage'));

const tab = ref<'umkm' | 'bumdes' | 'komoditas'>('umkm');
const modalOpen = ref<'umkm' | 'bumdes' | 'komoditas' | null>(null);
const deleteTarget = ref<{ kind: 'umkms' | 'bumdes' | 'commodities'; id: number; label: string } | null>(null);

const umkmForm = useForm({
    name: '',
    owner_name: '',
    category: 'Kuliner',
    description: '',
    featured_products: '',
    address: '',
    whatsapp: '',
    operating_hours: '',
    latitude: '' as string | number,
    longitude: '' as string | number,
    is_verified: true,
    is_published: true,
    photo: null as File | null,
});

const bumdesForm = useForm({
    name: '',
    sector: '',
    manager_name: '',
    description: '',
    products_services: '',
    contact_phone: '',
    report_summary: '',
    is_active: true,
    is_published: true,
});

const commodityForm = useForm({
    name: '',
    category: 'pertanian',
    unit: 'kg',
    price: 0,
    source: '',
    recorded_at: new Date().toISOString().slice(0, 10),
    notes: '',
    is_published: true,
});

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
}

function submitUmkm() {
    umkmForm.post('/admin/economy/umkms', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            umkmForm.reset();
        },
    });
}

function submitBumdes() {
    bumdesForm.post('/admin/economy/bumdes', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            bumdesForm.reset();
        },
    });
}

function submitCommodity() {
    commodityForm.post('/admin/economy/commodities', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            commodityForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/economy/${deleteTarget.value.kind}/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="UMKM, BUMDes & Komoditas"
        subtitle="Kelola direktori usaha warga, unit usaha BUMDes, dan harga komoditas lokal"
    >
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab ekonomi desa">
                    <button type="button" role="tab" :aria-selected="tab === 'umkm'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'umkm' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'umkm'">
                        UMKM ({{ umkms.total }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'bumdes'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'bumdes' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'bumdes'">
                        BUMDes ({{ bumdesUnits.length }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'komoditas'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'komoditas' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'komoditas'">
                        Komoditas ({{ commodities.length }})
                    </button>
                </div>

                <button v-if="canManage" type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="modalOpen = tab">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    {{ tab === 'umkm' ? 'Tambah UMKM' : tab === 'bumdes' ? 'Tambah Unit BUMDes' : 'Tambah Komoditas' }}
                </button>
            </div>

            <section v-if="tab === 'umkm'" class="space-y-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div v-if="umkms.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Nama Usaha</th>
                                    <th class="py-3 px-4 font-semibold">Kategori</th>
                                    <th class="py-3 px-4 font-semibold">Produk Unggulan</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                    <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="u in umkms.data" :key="u.id">
                                    <td class="py-3 px-4">
                                        <p class="font-medium text-[#0F172A]">{{ u.name }}</p>
                                        <p class="text-xs text-[#64748B]">{{ u.owner_name || '-' }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-[#475569]">{{ u.category }}</td>
                                    <td class="py-3 px-4 text-[#334155]">{{ u.featured_products || '-' }}</td>
                                    <td class="py-3 px-4">
                                        <StatusBadge :label="u.is_verified ? 'Terverifikasi' : 'Belum Verifikasi'" :tone="u.is_verified ? 'success' : 'warning'" />
                                    </td>
                                    <td v-if="canManage" class="py-3 px-4 text-right">
                                        <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${u.name}`" @click="deleteTarget = { kind: 'umkms', id: u.id, label: u.name }">
                                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6">
                        <EmptyState title="Belum ada data UMKM" description="Tambahkan pelaku UMKM desa untuk ditampilkan pada direktori ekonomi publik." />
                    </div>
                </div>
                <Pagination :links="umkms.links" :from="umkms.from" :to="umkms.to" :total="umkms.total" />
            </section>

            <section v-else-if="tab === 'bumdes'" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="bumdesUnits.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Unit Usaha</th>
                                <th class="py-3 px-4 font-semibold">Sektor</th>
                                <th class="py-3 px-4 font-semibold">Pengelola</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="b in bumdesUnits" :key="b.id">
                                <td class="py-3 px-4 font-medium text-[#0F172A]">{{ b.name }}</td>
                                <td class="py-3 px-4 text-[#475569]">{{ b.sector }}</td>
                                <td class="py-3 px-4 text-[#334155]">{{ b.manager_name || '-' }}</td>
                                <td class="py-3 px-4"><StatusBadge :label="b.is_active ? 'Aktif' : 'Nonaktif'" :tone="b.is_active ? 'success' : 'neutral'" /></td>
                                <td v-if="canManage" class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${b.name}`" @click="deleteTarget = { kind: 'bumdes', id: b.id, label: b.name }">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada unit BUMDes" description="Tambahkan unit usaha BUMDes beserta layanan dan ringkasan laporan publik." />
                </div>
            </section>

            <section v-else class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="commodities.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Komoditas</th>
                                <th class="py-3 px-4 font-semibold">Kategori</th>
                                <th class="py-3 px-4 font-semibold text-right">Harga</th>
                                <th class="py-3 px-4 font-semibold">Tanggal</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="c in commodities" :key="c.id">
                                <td class="py-3 px-4 font-medium text-[#0F172A]">{{ c.name }}</td>
                                <td class="py-3 px-4 text-[#475569] capitalize">{{ c.category }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-[#173B70]">{{ rupiah(c.price) }} / {{ c.unit }}</td>
                                <td class="py-3 px-4 text-xs text-[#475569]">{{ formatDate(c.recorded_at) }}</td>
                                <td v-if="canManage" class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${c.name}`" @click="deleteTarget = { kind: 'commodities', id: c.id, label: c.name }">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada harga komoditas" description="Catat harga komoditas pertanian, peternakan, atau pangan lokal." />
                </div>
            </section>
        </div>

        <ModalDialog :open="modalOpen === 'umkm'" title="Tambah UMKM Desa" max-width="lg" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitUmkm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="um-name" class="block text-sm font-medium mb-1">Nama Usaha</label>
                        <input id="um-name" v-model="umkmForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="um-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <input id="um-cat" v-model="umkmForm.category" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="um-owner" class="block text-sm font-medium mb-1">Pemilik (opsional)</label>
                        <input id="um-owner" v-model="umkmForm.owner_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="um-wa" class="block text-sm font-medium mb-1">WhatsApp Publik</label>
                        <input id="um-wa" v-model="umkmForm.whatsapp" type="text" placeholder="628..." class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="um-prod" class="block text-sm font-medium mb-1">Produk Unggulan</label>
                    <input id="um-prod" v-model="umkmForm.featured_products" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="um-desc" class="block text-sm font-medium mb-1">Deskripsi</label>
                    <textarea id="um-desc" v-model="umkmForm.description" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="um-lat" class="block text-sm font-medium mb-1">Latitude (opsional)</label>
                        <input id="um-lat" v-model="umkmForm.latitude" type="number" step="any" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="um-lng" class="block text-sm font-medium mb-1">Longitude (opsional)</label>
                        <input id="um-lng" v-model="umkmForm.longitude" type="number" step="any" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="umkmForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan UMKM</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="modalOpen === 'bumdes'" title="Tambah Unit BUMDes" max-width="lg" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitBumdes">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bm-name" class="block text-sm font-medium mb-1">Nama Unit Usaha</label>
                        <input id="bm-name" v-model="bumdesForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="bm-sec" class="block text-sm font-medium mb-1">Sektor</label>
                        <input id="bm-sec" v-model="bumdesForm.sector" type="text" required placeholder="Perdagangan / Air / dll" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="bm-prod" class="block text-sm font-medium mb-1">Produk / Layanan</label>
                    <textarea id="bm-prod" v-model="bumdesForm.products_services" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div>
                    <label for="bm-rep" class="block text-sm font-medium mb-1">Ringkasan Laporan Publik (opsional)</label>
                    <textarea id="bm-rep" v-model="bumdesForm.report_summary" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="bumdesForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Unit</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="modalOpen === 'komoditas'" title="Tambah Harga Komoditas" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitCommodity">
                <div>
                    <label for="cm-name" class="block text-sm font-medium mb-1">Nama Komoditas</label>
                    <input id="cm-name" v-model="commodityForm.name" type="text" required placeholder="Mis. Beras Medium" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="cm-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <input id="cm-cat" v-model="commodityForm.category" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="cm-unit" class="block text-sm font-medium mb-1">Satuan</label>
                        <input id="cm-unit" v-model="commodityForm.unit" type="text" required placeholder="kg / liter / ikat" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="cm-price" class="block text-sm font-medium mb-1">Harga (Rp)</label>
                        <input id="cm-price" v-model.number="commodityForm.price" type="number" min="0" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="cm-date" class="block text-sm font-medium mb-1">Tanggal Pantau</label>
                        <input id="cm-date" v-model="commodityForm.recorded_at" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="cm-src" class="block text-sm font-medium mb-1">Sumber Data (opsional)</label>
                    <input id="cm-src" v-model="commodityForm.source" type="text" placeholder="Pasar Desa / Kelompok Tani" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="commodityForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Harga</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus data?" :message="`Data '${deleteTarget?.label ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
