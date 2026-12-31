<script setup lang="ts">
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatDate } from '@/utils/format';

defineProps<{
    activities: Array<{
        id: number;
        title: string;
        location: string | null;
        activity_date: string;
        activity_time: string | null;
        target_group: string | null;
        description: string | null;
    }>;
}>();
</script>

<template>
    <PublicLayout title="Jadwal Posyandu & Kesehatan">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Jadwal Posyandu & Kesehatan</h1>
                <p class="mt-2 text-base text-[#475569]">Informasi jadwal kegiatan Posyandu dan layanan kesehatan masyarakat desa.</p>
            </header>

            <div v-if="activities.length > 0" class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-xl bg-white">
                <article v-for="act in activities" :key="act.id" class="p-6 space-y-1.5">
                    <p class="text-xs font-semibold text-[#1D4ED8]">
                        {{ formatDate(act.activity_date) }}
                        <span v-if="act.activity_time"> · {{ act.activity_time }}</span>
                    </p>
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ act.title }}</h2>
                    <p class="text-sm text-[#475569]">
                        <span v-if="act.location">Lokasi: {{ act.location }}</span>
                        <span v-if="act.target_group"> · Sasaran: {{ act.target_group }}</span>
                    </p>
                    <p v-if="act.description" class="text-sm text-[#334155] pt-1">{{ act.description }}</p>
                </article>
            </div>
            <EmptyState v-else title="Belum ada jadwal kegiatan kesehatan" description="Jadwal Posyandu dan kegiatan kesehatan yang dipublikasikan akan ditampilkan di halaman ini." />

            <p class="text-xs text-[#64748B]">
                Data pengukuran kesehatan individu bersifat privat dan hanya dapat diakses oleh petugas berwenang sesuai ketentuan perlindungan data pribadi.
            </p>
        </div>
    </PublicLayout>
</template>
