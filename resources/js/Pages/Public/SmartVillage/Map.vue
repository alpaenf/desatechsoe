<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import PublicLayout from '@/Layouts/PublicLayout.vue';

interface LayerItem {
    id: number;
    name: string;
    slug: string;
    color: string;
}

interface FeatureItem {
    id: number;
    map_layer_id: number | null;
    name: string;
    category: string;
    description: string | null;
    geometry_type: 'Point' | 'LineString' | 'Polygon';
    geojson: unknown;
    latitude: number | null;
    longitude: number | null;
    address: string | null;
    layer?: LayerItem | null;
}

interface ProjectPoint {
    id: number;
    title: string;
    sector: string;
    fiscal_year: number;
    progress_percent: number;
    status: string;
    location: string | null;
    latitude: number;
    longitude: number;
}

interface UmkmPoint {
    id: number;
    name: string;
    category: string;
    address: string | null;
    whatsapp: string | null;
    latitude: number;
    longitude: number;
}

interface TourismPoint {
    id: number;
    name: string;
    category: string;
    location: string | null;
    ticket_price: string | null;
    latitude: number;
    longitude: number;
}

const props = defineProps<{
    layers: LayerItem[];
    features: FeatureItem[];
    projectPoints: ProjectPoint[];
    umkmPoints: UmkmPoint[];
    tourismPoints: TourismPoint[];
}>();

const mapEl = ref<HTMLDivElement | null>(null);
let map: L.Map | null = null;
const groups: Record<string, L.LayerGroup> = {};

const activeGroups = reactive({
    fasilitas: true,
    pembangunan: true,
    umkm: true,
    wisata: true,
});

const totalMapped = computed(
    () =>
        props.features.length +
        props.projectPoints.length +
        props.umkmPoints.length +
        props.tourismPoints.length
);

function escapeHtml(value: string | null | undefined): string {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function buildLayers() {
    if (!map) return;

    Object.values(groups).forEach((g) => g.clearLayers());
    const bounds: L.LatLngExpression[] = [];

    groups.fasilitas = groups.fasilitas ?? L.layerGroup();
    props.features.forEach((f) => {
        const color = f.layer?.color || '#173B70';
        const popup = `<strong>${escapeHtml(f.name)}</strong><br><span style="font-size:12px;color:#475569">${escapeHtml(f.category)}${f.address ? ' · ' + escapeHtml(f.address) : ''}</span>${f.description ? '<p style="margin-top:4px;font-size:12px">' + escapeHtml(f.description) + '</p>' : ''}`;
        if (f.geojson && (f.geometry_type === 'Polygon' || f.geometry_type === 'LineString')) {
            const gj = L.geoJSON(f.geojson as GeoJSON.GeoJsonObject, {
                style: { color, weight: 2, fillOpacity: 0.2 },
            }).bindPopup(popup);
            gj.addTo(groups.fasilitas);
            try {
                const b = gj.getBounds();
                if (b.isValid()) {
                    bounds.push(b.getSouthWest(), b.getNorthEast());
                }
            } catch {
                // ignore invalid geometry bounds
            }
        } else if (f.latitude !== null && f.longitude !== null) {
            L.circleMarker([f.latitude, f.longitude], {
                radius: 8,
                fillColor: color,
                color: '#FFFFFF',
                weight: 2,
                fillOpacity: 0.9,
            })
                .bindPopup(popup)
                .addTo(groups.fasilitas);
            bounds.push([f.latitude, f.longitude]);
        }
    });

    groups.pembangunan = groups.pembangunan ?? L.layerGroup();
    props.projectPoints.forEach((p) => {
        const popup = `<strong>${escapeHtml(p.title)}</strong><br><span style="font-size:12px;color:#475569">${escapeHtml(p.sector)} (${p.fiscal_year}) · Progres ${p.progress_percent}%</span>`;
        L.circleMarker([p.latitude, p.longitude], {
            radius: 8,
            fillColor: '#2563EB',
            color: '#FFFFFF',
            weight: 2,
            fillOpacity: 0.9,
        })
            .bindPopup(popup)
            .addTo(groups.pembangunan);
        bounds.push([p.latitude, p.longitude]);
    });

    groups.umkm = groups.umkm ?? L.layerGroup();
    props.umkmPoints.forEach((u) => {
        const popup = `<strong>${escapeHtml(u.name)}</strong><br><span style="font-size:12px;color:#475569">UMKM · ${escapeHtml(u.category)}</span>`;
        L.circleMarker([u.latitude, u.longitude], {
            radius: 8,
            fillColor: '#15803D',
            color: '#FFFFFF',
            weight: 2,
            fillOpacity: 0.9,
        })
            .bindPopup(popup)
            .addTo(groups.umkm);
        bounds.push([u.latitude, u.longitude]);
    });

    groups.wisata = groups.wisata ?? L.layerGroup();
    props.tourismPoints.forEach((t) => {
        const popup = `<strong>${escapeHtml(t.name)}</strong><br><span style="font-size:12px;color:#475569">Wisata · ${escapeHtml(t.category)}${t.ticket_price ? ' · Tiket: ' + escapeHtml(t.ticket_price) : ''}</span>`;
        L.circleMarker([t.latitude, t.longitude], {
            radius: 8,
            fillColor: '#B45309',
            color: '#FFFFFF',
            weight: 2,
            fillOpacity: 0.9,
        })
            .bindPopup(popup)
            .addTo(groups.wisata);
        bounds.push([t.latitude, t.longitude]);
    });

    syncVisibility();

    if (bounds.length > 0) {
        map.fitBounds(L.latLngBounds(bounds).pad(0.2), { maxZoom: 15 });
    }
}

function syncVisibility() {
    if (!map) return;
    (Object.keys(activeGroups) as Array<keyof typeof activeGroups>).forEach((key) => {
        const group = groups[key];
        if (!group) return;
        if (activeGroups[key]) {
            if (!map!.hasLayer(group)) group.addTo(map!);
        } else if (map!.hasLayer(group)) {
            map!.removeLayer(group);
        }
    });
}

watch(activeGroups, syncVisibility);

onMounted(() => {
    if (!mapEl.value) return;
    map = L.map(mapEl.value, {
        scrollWheelZoom: false,
    }).setView([-7.6035, 109.0795], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    buildLayers();
});

onUnmounted(() => {
    map?.remove();
    map = null;
});
</script>

<template>
    <PublicLayout title="Peta Digital Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Peta Digital Desa</h1>
                <p class="mt-2 text-base text-[#475569]">Sebaran fasilitas umum, kegiatan pembangunan, pelaku UMKM, dan potensi wisata yang dipublikasikan.</p>
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <aside class="lg:col-span-3 bg-white border border-[#E2E8F0] rounded-xl p-5 space-y-4 h-fit">
                    <h2 class="text-sm font-bold text-[#0F172A]">Layer Peta</h2>
                    <div class="space-y-3 text-sm">
                        <label class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="activeGroups.fasilitas" type="checkbox" class="h-4 w-4 accent-[#173B70]" />
                                <span class="w-3 h-3 rounded-full bg-[#173B70] inline-block" aria-hidden="true" />
                                Fasilitas Umum
                            </span>
                            <span class="text-xs text-[#64748B]">{{ features.length }}</span>
                        </label>
                        <label class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="activeGroups.pembangunan" type="checkbox" class="h-4 w-4 accent-[#2563EB]" />
                                <span class="w-3 h-3 rounded-full bg-[#2563EB] inline-block" aria-hidden="true" />
                                Pembangunan
                            </span>
                            <span class="text-xs text-[#64748B]">{{ projectPoints.length }}</span>
                        </label>
                        <label class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="activeGroups.umkm" type="checkbox" class="h-4 w-4 accent-[#15803D]" />
                                <span class="w-3 h-3 rounded-full bg-[#15803D] inline-block" aria-hidden="true" />
                                UMKM
                            </span>
                            <span class="text-xs text-[#64748B]">{{ umkmPoints.length }}</span>
                        </label>
                        <label class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="activeGroups.wisata" type="checkbox" class="h-4 w-4 accent-[#B45309]" />
                                <span class="w-3 h-3 rounded-full bg-[#B45309] inline-block" aria-hidden="true" />
                                Wisata
                            </span>
                            <span class="text-xs text-[#64748B]">{{ tourismPoints.length }}</span>
                        </label>
                    </div>
                    <p v-if="totalMapped === 0" class="pt-3 border-t border-[#E2E8F0] text-xs text-[#64748B]">
                        Belum ada titik koordinat publik yang diinput. Peta dasar menampilkan wilayah Desa Ciwuni, Kecamatan Kesugihan Kidul, Kabupaten Cilacap.
                    </p>
                </aside>

                <div class="lg:col-span-9 bg-white border border-[#E2E8F0] rounded-xl overflow-hidden relative z-0 isolate">
                    <div ref="mapEl" class="w-full h-[460px] sm:h-[540px] z-0" aria-label="Peta interaktif Desa" />
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
