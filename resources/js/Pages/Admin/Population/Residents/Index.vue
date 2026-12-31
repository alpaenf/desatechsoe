<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Search, Download, Upload } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission, maskNik } from '@/utils/format';
import type { DusunItem, Paginated, SharedProps } from '@/types';

interface ResidentRow {
    id: number;
    nik: string;
    kk_number: string | null;
    family_card_id: number | null;
    name: string;
    birth_place: string;
    birth_date: string;
    gender: 'L' | 'P';
    religion: string | null;
    marital_status: string | null;
    education: string | null;
    occupation: string | null;
    family_role: string | null;
    address: string | null;
    dusun_id: number | null;
    rw_id: number | null;
    rt_id: number | null;
    phone: string | null;
    status: 'aktif' | 'pindah' | 'meninggal';
    dusun?: { id: number; name: string } | null;
    rw?: { id: number; number: string } | null;
    rt?: { id: number; number: string } | null;
}

const props = defineProps<{
    residents: Paginated<ResidentRow>;
    dusuns: DusunItem[];
    familyCards: Array<{ id: number; kk_number: string; head_name: string }>;
    filters: { q: string; dusun_id: string; gender: string; status: string };
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);

const search = ref(props.filters.q);
const dusunId = ref(props.filters.dusun_id);
const gender = ref(props.filters.gender);
const status = ref(props.filters.status);

const modalOpen = ref(false);
const importOpen = ref(false);
const editing = ref<ResidentRow | null>(null);
const deleteTarget = ref<ResidentRow | null>(null);
const revealNikIds = ref<number[]>([]);

const form = useForm({
    nik: '',
    kk_number: '',
    family_card_id: '' as string | number,
    name: '',
    birth_place: '',
    birth_date: '',
    gender: 'L' as 'L' | 'P',
    religion: 'Islam',
    marital_status: 'Belum Kawin',
    education: '',
    occupation: '',
    family_role: '',
    address: '',
    dusun_id: '' as string | number,
    phone: '',
    status: 'aktif' as 'aktif' | 'pindah' | 'meninggal',
});

const importForm = useForm({
    file: null as File | null,
});

function toggleNik(id: number) {
    if (revealNikIds.value.includes(id)) {
        revealNikIds.value = revealNikIds.value.filter((v) => v !== id);
    } else {
        revealNikIds.value.push(id);
    }
}

function applyFilter() {
    router.get(
        '/admin/residents',
        {
            q: search.value || undefined,
            dusun_id: dusunId.value || undefined,
            gender: gender.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.gender = 'L';
    form.status = 'aktif';
    form.religion = 'Islam';
    form.marital_status = 'Belum Kawin';
    modalOpen.value = true;
}

function openEdit(row: ResidentRow) {
    editing.value = row;
    form.nik = row.nik;
    form.kk_number = row.kk_number ?? '';
    form.family_card_id = row.family_card_id ?? '';
    form.name = row.name;
    form.birth_place = row.birth_place;
    form.birth_date = row.birth_date.slice(0, 10);
    form.gender = row.gender;
    form.religion = row.religion ?? '';
    form.marital_status = row.marital_status ?? '';
    form.education = row.education ?? '';
    form.occupation = row.occupation ?? '';
    form.family_role = row.family_role ?? '';
    form.address = row.address ?? '';
    form.dusun_id = row.dusun_id ?? '';
    form.phone = row.phone ?? '';
    form.status = row.status;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/admin/residents/${editing.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/residents', {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function setImportFile(event: Event) {
    const input = event.target as HTMLInputElement;
    importForm.file = input.files?.[0] ?? null;
}

function submitImport() {
    importForm.post('/admin/residents/import', {
        forceFormData: true,
        onSuccess: () => {
            importOpen.value = false;
            importForm.reset();
        },
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/residents/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Data Penduduk" subtitle="Basis data kependudukan internal. Akses dibatasi hanya untuk petugas berwenang.">
        <template #actions>
            <button
                v-if="hasPermission(user, 'population.import')"
                type="button"
                class="min-h-[40px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                @click="importOpen = true"
            >
                <Upload class="w-4 h-4" aria-hidden="true" />
                <span>Import CSV</span>
            </button>
            <a
                v-if="hasPermission(user, 'population.export')"
                href="/admin/residents/export"
                class="min-h-[40px] px-3.5 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
            >
                <Download class="w-4 h-4" aria-hidden="true" />
                <span>Export CSV</span>
            </a>
            <button
                v-if="hasPermission(user, 'population.create')"
                type="button"
                class="min-h-[40px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]"
                @click="openCreate"
            >
                Tambah Penduduk
            </button>
        </template>

        <form class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3" @submit.prevent="applyFilter">
            <div class="lg:col-span-4 relative">
                <label for="res-search" class="sr-only">Cari nama atau NIK</label>
                <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true" />
                <input
                    id="res-search"
                    v-model="search"
                    type="search"
                    placeholder="Cari nama, NIK, atau nomor KK..."
                    class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm"
                />
            </div>
            <select v-model="dusunId" aria-label="Filter dusun" class="lg:col-span-3 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                <option value="">Semua Dusun</option>
                <option v-for="d in dusuns" :key="d.id" :value="String(d.id)">{{ d.name }}</option>
            </select>
            <select v-model="gender" aria-label="Filter jenis kelamin" class="lg:col-span-2 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                <option value="">L / P</option>
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <select v-model="status" aria-label="Filter status penduduk" class="lg:col-span-2 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="pindah">Pindah</option>
                <option value="meninggal">Meninggal</option>
            </select>
            <button type="submit" class="lg:col-span-1 min-h-[42px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">
                Cari
            </button>
        </form>

        <div v-if="residents.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Nama & NIK</th>
                            <th class="py-3 px-4 font-semibold">L/P & TTL</th>
                            <th class="py-3 px-4 font-semibold">Wilayah</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="row in residents.data" :key="row.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ row.name }}</p>
                                <p class="text-xs text-[#475569] flex items-center gap-2">
                                    <span>{{ revealNikIds.includes(row.id) ? row.nik : maskNik(row.nik) }}</span>
                                    <button type="button" class="text-[#1D4ED8] hover:underline" @click="toggleNik(row.id)">
                                        {{ revealNikIds.includes(row.id) ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </p>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">
                                <p class="font-medium text-[#0F172A]">{{ row.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                                <p>{{ row.birth_place }}, {{ formatDate(row.birth_date) }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">
                                {{ row.dusun?.name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <StatusBadge
                                    :label="row.status === 'aktif' ? 'Aktif' : row.status === 'pindah' ? 'Pindah' : 'Meninggal'"
                                    :tone="row.status === 'aktif' ? 'success' : row.status === 'pindah' ? 'warning' : 'danger'"
                                />
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button v-if="hasPermission(user, 'population.update')" type="button" class="min-h-[34px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium" @click="openEdit(row)">Edit</button>
                                <button v-if="hasPermission(user, 'population.delete')" type="button" class="min-h-[34px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C]" @click="deleteTarget = row">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState
            v-else
            title="Belum ada data penduduk"
            description="Tambahkan penduduk satu per satu atau unggah file CSV menggunakan template yang tersedia."
        />

        <Pagination :links="residents.links" :from="residents.from" :to="residents.to" :total="residents.total" />

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Data Penduduk' : 'Tambah Data Penduduk'" max-width="2xl" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="r-nik" class="block text-sm font-medium mb-1">NIK (16 digit)</label>
                        <input id="r-nik" v-model="form.nik" type="text" maxlength="16" required inputmode="numeric" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="form.errors.nik" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.nik }}</p>
                    </div>
                    <div>
                        <label for="r-kk" class="block text-sm font-medium mb-1">Nomor KK (opsional, 16 digit)</label>
                        <input id="r-kk" v-model="form.kk_number" type="text" maxlength="16" inputmode="numeric" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="form.errors.kk_number" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.kk_number }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="r-name" class="block text-sm font-medium mb-1">Nama Lengkap</label>
                        <input id="r-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-bp" class="block text-sm font-medium mb-1">Tempat Lahir</label>
                        <input id="r-bp" v-model="form.birth_place" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-bd" class="block text-sm font-medium mb-1">Tanggal Lahir</label>
                        <input id="r-bd" v-model="form.birth_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-gender" class="block text-sm font-medium mb-1">Jenis Kelamin</label>
                        <select id="r-gender" v-model="form.gender" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label for="r-rel" class="block text-sm font-medium mb-1">Agama</label>
                        <select id="r-rel" v-model="form.religion" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen</option>
                            <option value="Katolik">Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Konghucu">Konghucu</option>
                        </select>
                    </div>
                    <div>
                        <label for="r-mar" class="block text-sm font-medium mb-1">Status Perkawinan</label>
                        <select id="r-mar" v-model="form.marital_status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="Belum Kawin">Belum Kawin</option>
                            <option value="Kawin">Kawin</option>
                            <option value="Cerai Hidup">Cerai Hidup</option>
                            <option value="Cerai Mati">Cerai Mati</option>
                        </select>
                    </div>
                    <div>
                        <label for="r-edu" class="block text-sm font-medium mb-1">Pendidikan</label>
                        <input id="r-edu" v-model="form.education" type="text" placeholder="SD / SMP / SMA / S1" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-occ" class="block text-sm font-medium mb-1">Pekerjaan</label>
                        <input id="r-occ" v-model="form.occupation" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-dusun" class="block text-sm font-medium mb-1">Dusun</label>
                        <select id="r-dusun" v-model="form.dusun_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="">Pilih dusun</option>
                            <option v-for="d in dusuns" :key="d.id" :value="d.id">{{ d.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="r-phone" class="block text-sm font-medium mb-1">Telepon (opsional)</label>
                        <input id="r-phone" v-model="form.phone" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="r-status" class="block text-sm font-medium mb-1">Status Penduduk</label>
                        <select id="r-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="aktif">Aktif</option>
                            <option value="pindah">Pindah</option>
                            <option value="meninggal">Meninggal</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="r-addr" class="block text-sm font-medium mb-1">Alamat</label>
                        <textarea id="r-addr" v-model="form.address" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan Data</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="importOpen" title="Import Data Penduduk (CSV)" @close="importOpen = false">
            <form class="space-y-4" @submit.prevent="submitImport">
                <p class="text-sm text-[#475569]">
                    Unggah file CSV dengan validasi otomatis NIK 16 digit dan duplikasi. Unduh format terlebih dahulu agar kolom sesuai.
                </p>
                <a href="/admin/residents/import-template" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1D4ED8] hover:underline">
                    <Download class="w-4 h-4" aria-hidden="true" />
                    <span>Unduh Template CSV</span>
                </a>
                <div>
                    <label for="csv-file" class="block text-sm font-medium mb-1">Pilih Berkas CSV</label>
                    <input id="csv-file" type="file" accept=".csv,text/csv" required class="block w-full text-sm text-[#475569]" @change="setImportFile" />
                    <p v-if="importForm.errors.file" class="text-xs text-[#B91C1C] mt-1">{{ importForm.errors.file }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="importOpen = false">Batal</button>
                    <button type="submit" :disabled="importForm.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">
                        {{ importForm.processing ? 'Mengimpor...' : 'Mulai Import' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Data Penduduk" :message="`Hapus data penduduk '${deleteTarget?.name ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
