<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { hasPermission, maskNik } from '@/utils/format';
import type { DusunItem, Paginated, SharedProps } from '@/types';

interface FamilyCardRow {
    id: number;
    kk_number: string;
    head_name: string;
    address: string | null;
    status: 'aktif' | 'nonaktif';
    members_count: number;
    dusun?: { id: number; name: string } | null;
}

const props = defineProps<{
    cards: Paginated<FamilyCardRow>;
    dusuns: DusunItem[];
    filters: { q: string };
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'families.manage'));
const search = ref(props.filters.q);
const modalOpen = ref(false);

const form = useForm({
    kk_number: '',
    head_name: '',
    address: '',
    dusun_id: '' as string | number,
    issued_date: '',
    status: 'aktif',
});

function applySearch() {
    router.get('/admin/family-cards', { q: search.value || undefined }, { preserveState: true, replace: true });
}

function submit() {
    form.post('/admin/family-cards', {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <AdminLayout title="Kartu Keluarga (KK)" subtitle="Manajemen keluarga internal desa. Dokumen internal bukan pengganti resmi Dukcapil.">
        <template v-if="canManage" #actions>
            <button type="button" class="min-h-[40px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="modalOpen = true">
                Tambah KK
            </button>
        </template>

        <form class="mb-5 flex gap-2 max-w-md" @submit.prevent="applySearch">
            <label for="kk-search" class="sr-only">Cari KK atau kepala keluarga</label>
            <input id="kk-search" v-model="search" type="search" placeholder="Cari nomor KK atau kepala keluarga..." class="flex-1 min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
            <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">Cari</button>
        </form>

        <div v-if="cards.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Kepala Keluarga</th>
                            <th class="py-3 px-4 font-semibold">Nomor KK</th>
                            <th class="py-3 px-4 font-semibold">Dusun</th>
                            <th class="py-3 px-4 font-semibold">Anggota</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="card in cards.data" :key="card.id">
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ card.head_name }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ maskNik(card.kk_number) }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ card.dusun?.name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-xs font-medium text-[#0F172A]">{{ card.members_count }} jiwa</td>
                            <td class="py-3.5 px-4"><StatusBadge :label="card.status === 'aktif' ? 'Aktif' : 'Nonaktif'" :tone="card.status === 'aktif' ? 'success' : 'neutral'" /></td>
                            <td class="py-3.5 px-4 text-right">
                                <Link :href="`/admin/family-cards/${card.id}`" class="inline-flex min-h-[34px] px-3 items-center rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]">
                                    Kelola Anggota
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada data Kartu Keluarga" description="Tambahkan data KK untuk menghubungkan susunan anggota keluarga penduduk." />
        <Pagination :links="cards.links" :from="cards.from" :to="cards.to" :total="cards.total" />

        <ModalDialog :open="modalOpen" title="Tambah Kartu Keluarga" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="kk-num" class="block text-sm font-medium mb-1">Nomor KK (16 digit)</label>
                    <input id="kk-num" v-model="form.kk_number" type="text" maxlength="16" required inputmode="numeric" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.kk_number" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.kk_number }}</p>
                </div>
                <div>
                    <label for="kk-head" class="block text-sm font-medium mb-1">Nama Kepala Keluarga</label>
                    <input id="kk-head" v-model="form.head_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="kk-dusun" class="block text-sm font-medium mb-1">Dusun</label>
                    <select id="kk-dusun" v-model="form.dusun_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                        <option value="">Pilih dusun</option>
                        <option v-for="d in dusuns" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="kk-addr" class="block text-sm font-medium mb-1">Alamat</label>
                    <textarea id="kk-addr" v-model="form.address" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan KK</button>
                </div>
            </form>
        </ModalDialog>
    </AdminLayout>
</template>
