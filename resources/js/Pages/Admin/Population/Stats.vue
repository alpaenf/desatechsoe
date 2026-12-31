<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import SimpleBarChart from '@/Components/SimpleBarChart.vue';

interface StatBucket {
    label: string;
    count: number;
}

defineProps<{
    summary: {
        total: number;
        male: number;
        female: number;
        family_cards: number;
        dusuns: number;
        rws: number;
        rts: number;
    };
    byDusun: StatBucket[];
    byAge: StatBucket[];
    byEducation: StatBucket[];
    byOccupation: StatBucket[];
    byReligion: StatBucket[];
    byMarital: StatBucket[];
}>();
</script>

<template>
    <AdminLayout title="Statistik Kependudukan" subtitle="Rekap real-time berdasarkan data penduduk aktif yang tersimpan di sistem.">
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Total Penduduk Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ summary.total }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Laki-laki</p>
                <p class="mt-1.5 text-2xl font-bold text-[#173B70]">{{ summary.male }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Perempuan</p>
                <p class="mt-1.5 text-2xl font-bold text-[#2563EB]">{{ summary.female }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                <p class="text-xs font-medium text-[#475569]">Kartu Keluarga Aktif</p>
                <p class="mt-1.5 text-2xl font-bold text-[#0F172A]">{{ summary.family_cards }}</p>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-4">Sebaran penduduk per dusun</h2>
                <SimpleBarChart v-if="byDusun.length > 0" :items="byDusun" color="#173B70" label="Penduduk per dusun" />
                <p v-else class="text-sm text-[#475569]">Belum ada data dusun atau penduduk.</p>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-4">Distribusi kelompok umur</h2>
                <SimpleBarChart :items="byAge" color="#2563EB" label="Kelompok umur" />
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Berdasarkan Pendidikan</h2>
                <ul v-if="byEducation.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="item in byEducation" :key="item.label" class="py-2 flex justify-between gap-2">
                        <span class="text-[#334155]">{{ item.label }}</span>
                        <span class="font-semibold text-[#0F172A]">{{ item.count }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada data penduduk aktif.</p>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Berdasarkan Pekerjaan</h2>
                <ul v-if="byOccupation.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="item in byOccupation" :key="item.label" class="py-2 flex justify-between gap-2">
                        <span class="text-[#334155]">{{ item.label }}</span>
                        <span class="font-semibold text-[#0F172A]">{{ item.count }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada data penduduk aktif.</p>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Berdasarkan Agama</h2>
                <ul v-if="byReligion.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="item in byReligion" :key="item.label" class="py-2 flex justify-between gap-2">
                        <span class="text-[#334155]">{{ item.label }}</span>
                        <span class="font-semibold text-[#0F172A]">{{ item.count }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada data penduduk aktif.</p>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-3">Berdasarkan Status Perkawinan</h2>
                <ul v-if="byMarital.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                    <li v-for="item in byMarital" :key="item.label" class="py-2 flex justify-between gap-2">
                        <span class="text-[#334155]">{{ item.label }}</span>
                        <span class="font-semibold text-[#0F172A]">{{ item.count }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-[#475569]">Belum ada data penduduk aktif.</p>
            </section>
        </div>
    </AdminLayout>
</template>
