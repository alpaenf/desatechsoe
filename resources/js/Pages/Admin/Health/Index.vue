<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Pencil, Trash2, ShieldAlert } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission } from '@/utils/format';
import type { Paginated, SharedProps } from '@/types';

defineProps<{
    activities: Array<{
        id: number;
        title: string;
        location: string | null;
        activity_date: string;
        activity_time: string | null;
        target_group: string | null;
        description?: string | null;
        attendance_count: number | null;
        is_published: boolean;
    }>;
    cadres: Array<{
        id: number;
        name: string;
        role_title: string;
        unit_name: string | null;
        phone: string | null;
        is_active: boolean;
    }>;
    measurements: Paginated<{
        id: number;
        subject_code: string;
        subject_name: string;
        age_months: number | null;
        gender: string | null;
        weight_kg: number | null;
        height_cm: number | null;
        nutrition_status: string | null;
        measured_at: string;
        activity?: { id: number; title: string } | null;
    }>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'health.manage'));

const tab = ref<'activities' | 'cadres' | 'measurements'>('activities');
const modalOpen = ref<'activities' | 'cadres' | 'measurements' | null>(null);
const editingActivityId = ref<number | null>(null);
const deleteTarget = ref<{ kind: 'activities' | 'cadres' | 'measurements'; id: number; label: string } | null>(null);

const activityForm = useForm({
    title: '',
    location: '',
    activity_date: new Date().toISOString().slice(0, 10),
    activity_time: '',
    target_group: 'Balita & Ibu Hamil',
    description: '',
    attendance_count: '' as string | number,
    is_published: true,
    publish_announcement: true,
});

const cadreForm = useForm({
    name: '',
    role_title: 'Kader Posyandu',
    unit_name: '',
    phone: '',
    is_active: true,
});

const measureForm = useForm({
    posyandu_activity_id: '' as string | number,
    subject_code: '',
    subject_name: '',
    age_months: '' as string | number,
    gender: 'L',
    weight_kg: '' as string | number,
    height_cm: '' as string | number,
    nutrition_status: '',
    measured_at: new Date().toISOString().slice(0, 10),
    notes: '',
});

function openCreateModal() {
    if (tab.value === 'activities') {
        editingActivityId.value = null;
        activityForm.reset();
        activityForm.activity_date = new Date().toISOString().slice(0, 10);
        activityForm.target_group = 'Balita & Ibu Hamil';
        activityForm.is_published = true;
        activityForm.publish_announcement = true;
    }
    modalOpen.value = tab.value;
}

function openEditActivity(a: {
    id: number;
    title: string;
    location: string | null;
    activity_date: string;
    activity_time: string | null;
    target_group: string | null;
    description?: string | null;
    is_published: boolean;
}) {
    editingActivityId.value = a.id;
    activityForm.title = a.title;
    activityForm.location = a.location ?? '';
    activityForm.activity_date = a.activity_date.slice(0, 10);
    activityForm.activity_time = a.activity_time ?? '';
    activityForm.target_group = a.target_group ?? '';
    activityForm.description = a.description ?? '';
    activityForm.is_published = a.is_published;
    activityForm.publish_announcement = a.is_published;
    modalOpen.value = 'activities';
}

function submitActivity() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            editingActivityId.value = null;
            activityForm.reset();
        },
    };
    if (editingActivityId.value) {
        activityForm.put(`/admin/health/activities/${editingActivityId.value}`, options);
    } else {
        activityForm.post('/admin/health/activities', options);
    }
}

function submitCadre() {
    cadreForm.post('/admin/health/cadres', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            cadreForm.reset();
        },
    });
}

function submitMeasurement() {
    measureForm.post('/admin/health/measurements', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            measureForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/health/${deleteTarget.value.kind}/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Posyandu & Pemantauan Kesehatan"
        subtitle="Jadwal kegiatan publik, daftar kader, dan pencatatan pengukuran privat (terbatas petugas berwenang)"
    >
        <div class="space-y-6">
            <div class="rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs text-[#92400E] flex items-start gap-2.5">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                <p>Data pengukuran kesehatan individu bersifat sensitif/privat sesuai UU PDP dan tidak pernah ditampilkan pada portal publik. Hanya jadwal kegiatan Posyandu yang dipublikasikan.</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab kesehatan">
                    <button type="button" role="tab" :aria-selected="tab === 'activities'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'activities' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'activities'">
                        Jadwal ({{ activities.length }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'cadres'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'cadres' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'cadres'">
                        Kader ({{ cadres.length }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'measurements'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'measurements' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'measurements'">
                        Pengukuran Privat ({{ measurements.total }})
                    </button>
                </div>

                <button v-if="canManage" type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="openCreateModal">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    {{ tab === 'activities' ? 'Tambah Jadwal' : tab === 'cadres' ? 'Tambah Kader' : 'Catat Pengukuran' }}
                </button>
            </div>

            <section v-if="tab === 'activities'" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="activities.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Kegiatan</th>
                                <th class="py-3 px-4 font-semibold">Tanggal</th>
                                <th class="py-3 px-4 font-semibold">Lokasi</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="a in activities" :key="a.id">
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ a.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ a.target_group || '-' }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(a.activity_date) }}</td>
                                <td class="py-3 px-4 text-[#334155]">{{ a.location || '-' }}</td>
                                <td class="py-3 px-4"><StatusBadge :label="a.is_published ? 'Publik' : 'Internal'" :tone="a.is_published ? 'success' : 'neutral'" /></td>
                                <td v-if="canManage" class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#173B70] hover:bg-[#EFF6FF]" :aria-label="`Edit ${a.title}`" @click="openEditActivity(a)">
                                        <Pencil class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${a.title}`" @click="deleteTarget = { kind: 'activities', id: a.id, label: a.title }">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6"><EmptyState title="Belum ada jadwal Posyandu" description="Tambahkan jadwal kegiatan Posyandu agar warga dapat mengetahui waktu dan lokasinya." /></div>
            </section>

            <section v-else-if="tab === 'cadres'" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="cadres.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Nama</th>
                                <th class="py-3 px-4 font-semibold">Peran</th>
                                <th class="py-3 px-4 font-semibold">Unit / Pos</th>
                                <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="c in cadres" :key="c.id">
                                <td class="py-3 px-4 font-medium text-[#0F172A]">{{ c.name }}</td>
                                <td class="py-3 px-4 text-[#475569]">{{ c.role_title }}</td>
                                <td class="py-3 px-4 text-[#334155]">{{ c.unit_name || '-' }}</td>
                                <td v-if="canManage" class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${c.name}`" @click="deleteTarget = { kind: 'cadres', id: c.id, label: c.name }">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6"><EmptyState title="Belum ada data kader" description="Catat daftar kader Posyandu aktif di wilayah desa." /></div>
            </section>

            <section v-else class="space-y-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div v-if="measurements.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Kode & Nama (Privat)</th>
                                    <th class="py-3 px-4 font-semibold">Tanggal</th>
                                    <th class="py-3 px-4 font-semibold">BB / TB</th>
                                    <th class="py-3 px-4 font-semibold">Status Gizi</th>
                                    <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="m in measurements.data" :key="m.id">
                                    <td class="py-3 px-4">
                                        <p class="font-medium text-[#0F172A]">{{ m.subject_code }} · {{ m.subject_name }}</p>
                                        <p class="text-xs text-[#64748B]">{{ m.age_months ? `${m.age_months} bulan` : '-' }} {{ m.gender || '' }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(m.measured_at) }}</td>
                                    <td class="py-3 px-4 text-[#334155] whitespace-nowrap">{{ m.weight_kg ?? '-' }} kg / {{ m.height_cm ?? '-' }} cm</td>
                                    <td class="py-3 px-4 text-xs font-medium text-[#0F172A]">{{ m.nutrition_status || '-' }}</td>
                                    <td v-if="canManage" class="py-3 px-4 text-right">
                                        <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${m.subject_code}`" @click="deleteTarget = { kind: 'measurements', id: m.id, label: m.subject_code }">
                                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6"><EmptyState title="Belum ada catatan pengukuran" description="Catatan pengukuran berat/tinggi badan privat hanya dikelola oleh petugas berwenang." /></div>
                </div>
                <Pagination :links="measurements.links" :from="measurements.from" :to="measurements.to" :total="measurements.total" />
            </section>
        </div>

        <ModalDialog :open="modalOpen === 'activities'" :title="editingActivityId ? 'Edit Jadwal Posyandu' : 'Tambah Jadwal Posyandu'" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitActivity">
                <div>
                    <label for="ha-title" class="block text-sm font-medium mb-1">Nama Kegiatan</label>
                    <input id="ha-title" v-model="activityForm.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="ha-date" class="block text-sm font-medium mb-1">Tanggal</label>
                        <input id="ha-date" v-model="activityForm.activity_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ha-time" class="block text-sm font-medium mb-1">Waktu</label>
                        <input id="ha-time" v-model="activityForm.activity_time" type="text" placeholder="08.00 - 11.00 WIB" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ha-loc" class="block text-sm font-medium mb-1">Lokasi</label>
                    <input id="ha-loc" v-model="activityForm.location" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="ha-target" class="block text-sm font-medium mb-1">Sasaran</label>
                    <input id="ha-target" v-model="activityForm.target_group" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="ha-desc" class="block text-sm font-medium mb-1">Keterangan (opsional)</label>
                    <textarea id="ha-desc" v-model="activityForm.description" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="flex items-center gap-2 text-sm text-[#0F172A]">
                    <input v-model="activityForm.is_published" type="checkbox" class="w-4 h-4 accent-[#173B70]" />
                    <span>Tampilkan jadwal pada portal publik</span>
                </label>
                <label v-if="activityForm.is_published" class="flex items-center gap-2 text-sm text-[#0F172A]">
                    <input v-model="activityForm.publish_announcement" type="checkbox" class="w-4 h-4 accent-[#173B70]" />
                    <span>Tayangkan juga di halaman Pengumuman</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="activityForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Jadwal</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="modalOpen === 'cadres'" title="Tambah Kader Posyandu" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitCadre">
                <div>
                    <label for="hc-name" class="block text-sm font-medium mb-1">Nama Kader</label>
                    <input id="hc-name" v-model="cadreForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="hc-role" class="block text-sm font-medium mb-1">Peran</label>
                    <input id="hc-role" v-model="cadreForm.role_title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="hc-unit" class="block text-sm font-medium mb-1">Pos / Dusun</label>
                    <input id="hc-unit" v-model="cadreForm.unit_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="cadreForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Kader</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="modalOpen === 'measurements'" title="Catat Pengukuran Privat" max-width="lg" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitMeasurement">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="hm-code" class="block text-sm font-medium mb-1">Kode Subjek</label>
                        <input id="hm-code" v-model="measureForm.subject_code" type="text" required placeholder="PSY-001" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="hm-name" class="block text-sm font-medium mb-1">Nama (Privat Internal)</label>
                        <input id="hm-name" v-model="measureForm.subject_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="hm-date" class="block text-sm font-medium mb-1">Tanggal Ukur</label>
                        <input id="hm-date" v-model="measureForm.measured_at" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="hm-age" class="block text-sm font-medium mb-1">Usia (bulan)</label>
                        <input id="hm-age" v-model="measureForm.age_months" type="number" min="0" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="hm-gender" class="block text-sm font-medium mb-1">JK</label>
                        <select id="hm-gender" v-model="measureForm.gender" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="hm-w" class="block text-sm font-medium mb-1">Berat (kg)</label>
                        <input id="hm-w" v-model="measureForm.weight_kg" type="number" step="0.01" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="hm-h" class="block text-sm font-medium mb-1">Tinggi (cm)</label>
                        <input id="hm-h" v-model="measureForm.height_cm" type="number" step="0.01" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="hm-st" class="block text-sm font-medium mb-1">Status Gizi</label>
                        <input id="hm-st" v-model="measureForm.nutrition_status" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="measureForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Catatan</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus data?" :message="`Data '${deleteTarget?.label ?? ''}' akan dihapus.`" confirm-label="Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
