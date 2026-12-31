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
import type { Paginated } from '@/types';

interface LayerItem {
    id: number;
    name: string;
    color: string;
    is_public: boolean;
}

interface FeatureItem {
    id: number;
    name: string;
    category: string;
    geometry_type: string;
    latitude: number | null;
    longitude: number | null;
    address: string | null;
    is_public: boolean;
    layer?: { id: number; name: string; color: string } | null;
}

defineProps<{
    layers: LayerItem[];
    features: Paginated<FeatureItem>;
}>();

const layerModalOpen = ref(false);
const featureModalOpen = ref(false);
const deleteTarget = ref<FeatureItem | null>(null);

const layerForm = useForm({
    name: '',
    color: '#2563EB',
    is_public: true,
});

const featureForm = useForm({
    map_layer_id: '' as string | number,
    name: '',
    category: 'fasilitas_umum',
    description: '',
    geometry_type: 'Point' as 'Point' | 'LineString' | 'Polygon',
    latitude: '' as string | number,
    longitude: '' as string | number,
    geojson_text: '',
    address: '',
    is_public: true,
});

function submitLayer() {
    layerForm.post('/admin/maps/layers', {
        preserveScroll: true,
        onSuccess: () => {
            layerModalOpen.value = false;
            layerForm.reset();
        },
    });
}

function submitFeature() {
    featureForm.post('/admin/maps/features', {
        preserveScroll: true,
        onSuccess: () => {
            featureModalOpen.value = false;
            featureForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/maps/features/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Peta Digital & Geospasial"
        subtitle="Kelola layer peta, titik lokasi fasilitas umum, dan objek GeoJSON"
    >
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <span v-for="l in layers" :key="l.id" class="inline-flex items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#0F172A]">
                        <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: l.color }" aria-hidden="true" />
                        {{ l.name }}
                    </span>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] inline-flex items-center gap-1.5" @click="layerModalOpen = true">
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Layer
                    </button>
                    <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="featureModalOpen = true">
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        Objek Peta
                    </button>
                </div>
            </div>

            <section class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="features.data.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Nama Lokasi</th>
                                <th class="py-3 px-4 font-semibold">Layer & Kategori</th>
                                <th class="py-3 px-4 font-semibold">Geometri & Koordinat</th>
                                <th class="py-3 px-4 font-semibold">Visibilitas</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="f in features.data" :key="f.id">
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ f.name }}</p>
                                    <p v-if="f.address" class="text-xs text-[#64748B]">{{ f.address }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569]">
                                    <p class="font-medium text-[#0F172A]">{{ f.layer?.name || '-' }}</p>
                                    <p>{{ f.category }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">
                                    {{ f.geometry_type }}
                                    <span v-if="f.latitude !== null && f.longitude !== null"> ({{ f.latitude }}, {{ f.longitude }})</span>
                                </td>
                                <td class="py-3 px-4">
                                    <StatusBadge :label="f.is_public ? 'Publik' : 'Internal'" :tone="f.is_public ? 'success' : 'neutral'" />
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${f.name}`" @click="deleteTarget = f">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6">
                    <EmptyState title="Belum ada objek peta" description="Tambahkan titik koordinat fasilitas umum atau tempelkan GeoJSON untuk batas wilayah." />
                </div>
            </section>
            <Pagination :links="features.links" :from="features.from" :to="features.to" :total="features.total" />
        </div>

        <ModalDialog :open="layerModalOpen" title="Tambah Layer Peta" @close="layerModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitLayer">
                <div>
                    <label for="ml-name" class="block text-sm font-medium mb-1">Nama Layer</label>
                    <input id="ml-name" v-model="layerForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="ml-color" class="block text-sm font-medium mb-1">Warna</label>
                    <input id="ml-color" v-model="layerForm.color" type="color" class="h-10 w-20 rounded border border-[#CBD5E1]" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="layerForm.is_public" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Tampilkan ke peta publik
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="layerModalOpen = false">Batal</button>
                    <button type="submit" :disabled="layerForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Layer</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="featureModalOpen" title="Tambah Objek Peta" max-width="lg" @close="featureModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitFeature">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mf-layer" class="block text-sm font-medium mb-1">Layer</label>
                        <select id="mf-layer" v-model="featureForm.map_layer_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="">Tanpa Layer</option>
                            <option v-for="l in layers" :key="l.id" :value="l.id">{{ l.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="mf-geom" class="block text-sm font-medium mb-1">Tipe Geometri</label>
                        <select id="mf-geom" v-model="featureForm.geometry_type" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="Point">Titik (Point)</option>
                            <option value="LineString">Garis (LineString)</option>
                            <option value="Polygon">Area (Polygon)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mf-name" class="block text-sm font-medium mb-1">Nama Lokasi</label>
                        <input id="mf-name" v-model="featureForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="mf-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <input id="mf-cat" v-model="featureForm.category" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div v-if="featureForm.geometry_type === 'Point'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="mf-lat" class="block text-sm font-medium mb-1">Latitude</label>
                        <input id="mf-lat" v-model="featureForm.latitude" type="number" step="any" placeholder="-7.6035" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="mf-lng" class="block text-sm font-medium mb-1">Longitude</label>
                        <input id="mf-lng" v-model="featureForm.longitude" type="number" step="any" placeholder="109.0795" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div v-else>
                    <label for="mf-gj" class="block text-sm font-medium mb-1">Data GeoJSON</label>
                    <textarea id="mf-gj" v-model="featureForm.geojson_text" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-xs font-mono" placeholder='{"type":"Feature","geometry":{...}}' />
                    <p v-if="featureForm.errors.geojson_text" class="mt-1 text-xs text-[#B91C1C]">{{ featureForm.errors.geojson_text }}</p>
                </div>
                <div>
                    <label for="mf-addr" class="block text-sm font-medium mb-1">Alamat (opsional)</label>
                    <input id="mf-addr" v-model="featureForm.address" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="featureForm.is_public" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Publikasikan di halaman peta warga
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="featureModalOpen = false">Batal</button>
                    <button type="submit" :disabled="featureForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Objek</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus objek peta?" :message="`Objek '${deleteTarget?.name ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
