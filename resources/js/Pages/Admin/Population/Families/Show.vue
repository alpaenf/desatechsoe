<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { hasPermission, maskNik } from '@/utils/format';
import type { SharedProps } from '@/types';

const props = defineProps<{
    card: {
        id: number;
        kk_number: string;
        head_name: string;
        address: string | null;
        dusun?: { name: string } | null;
        members: Array<{ id: number; name: string; nik: string; gender: string; family_role: string | null }>;
    };
    availableResidents: Array<{ id: number; nik: string; name: string; gender: string }>;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'families.manage'));

const form = useForm({
    resident_id: '' as string | number,
    family_role: 'Anggota Keluarga',
});

function attach() {
    form.post(`/admin/family-cards/${props.card.id}/members`, {
        onSuccess: () => form.reset('resident_id'),
    });
}

function detach(residentId: number) {
    router.delete(`/admin/family-cards/${props.card.id}/members/${residentId}`);
}
</script>

<template>
    <AdminLayout :title="`KK: ${card.head_name}`" :subtitle="`No. KK ${card.kk_number} · ${card.dusun?.name ?? '-'}`">
        <template #actions>
            <Link href="/admin/family-cards" class="min-h-[40px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium">Kembali</Link>
        </template>

        <form v-if="canManage && availableResidents.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl p-5 mb-6 grid grid-cols-1 md:grid-cols-12 gap-3 items-end" @submit.prevent="attach">
            <div class="md:col-span-6">
                <label for="fm-res" class="block text-sm font-medium mb-1">Tambah Anggota dari Data Penduduk</label>
                <select id="fm-res" v-model="form.resident_id" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                    <option value="">Pilih penduduk...</option>
                    <option v-for="r in availableResidents" :key="r.id" :value="r.id">{{ r.name }} ({{ maskNik(r.nik) }})</option>
                </select>
            </div>
            <div class="md:col-span-4">
                <label for="fm-role" class="block text-sm font-medium mb-1">Hubungan Keluarga</label>
                <select id="fm-role" v-model="form.family_role" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                    <option value="Kepala Keluarga">Kepala Keluarga</option>
                    <option value="Istri">Istri</option>
                    <option value="Anak">Anak</option>
                    <option value="Orang Tua">Orang Tua</option>
                    <option value="Famili Lain">Famili Lain</option>
                    <option value="Anggota Keluarga">Anggota Keluarga</option>
                </select>
            </div>
            <button type="submit" :disabled="form.processing" class="md:col-span-2 min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Tambahkan</button>
        </form>

        <div v-if="card.members.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Nama</th>
                            <th class="py-3 px-4 font-semibold">NIK</th>
                            <th class="py-3 px-4 font-semibold">L/P</th>
                            <th class="py-3 px-4 font-semibold">Hubungan</th>
                            <th v-if="canManage" class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="m in card.members" :key="m.id">
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ m.name }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ maskNik(m.nik) }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ m.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                            <td class="py-3.5 px-4 text-xs text-[#475569]">{{ m.family_role ?? '-' }}</td>
                            <td v-if="canManage" class="py-3.5 px-4 text-right">
                                <button type="button" class="text-xs font-medium text-[#B91C1C] hover:underline" @click="detach(m.id)">Keluarkan</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <EmptyState v-else title="Belum ada anggota keluarga" description="Hubungkan data penduduk ke Kartu Keluarga ini melalui formulir di atas." />
    </AdminLayout>
</template>
