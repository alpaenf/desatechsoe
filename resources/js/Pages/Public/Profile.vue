<script setup lang="ts">
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { DusunItem } from '@/types';

defineProps<{
    village: Record<string, string | number | null>;
    dusuns: DusunItem[];
    counts: {
        dusuns: number;
        rws: number;
        rts: number;
    };
}>();
</script>

<template>
    <PublicLayout :title="`Profil ${village.name}`">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-8 border-b border-[#E2E8F0]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Profil {{ village.name }}</h1>
                <p class="mt-2 text-base text-[#475569]">
                    Kecamatan {{ village.district }}, {{ village.regency }}, {{ village.province }}
                    <template v-if="village.code"> · Kode Desa {{ village.code }}</template>
                </p>
            </header>

            <div class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-10">
                <div class="lg:col-span-8 space-y-10">
                    <section v-if="village.vision || village.mission">
                        <h2 class="text-xl font-bold text-[#0F172A]">Visi dan Misi</h2>
                        <div class="mt-4 bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-5">
                            <div v-if="village.vision">
                                <h3 class="text-sm font-semibold text-[#1D4ED8]">Visi</h3>
                                <p class="mt-1.5 text-base text-[#0F172A] leading-relaxed">{{ village.vision }}</p>
                            </div>
                            <div v-if="village.mission">
                                <h3 class="text-sm font-semibold text-[#1D4ED8]">Misi</h3>
                                <p class="mt-1.5 text-sm text-[#334155] leading-relaxed whitespace-pre-line">{{ village.mission }}</p>
                            </div>
                        </div>
                    </section>

                    <section v-if="village.history || village.origin_story">
                        <h2 class="text-xl font-bold text-[#0F172A]">Sejarah dan Asal-Usul</h2>
                        <div class="mt-4 space-y-4 text-sm sm:text-base text-[#334155] leading-relaxed whitespace-pre-line">
                            <p v-if="village.history">{{ village.history }}</p>
                            <p v-if="village.origin_story">{{ village.origin_story }}</p>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-xl font-bold text-[#0F172A]">Kondisi Geografis dan Batas Wilayah</h2>
                        <p v-if="village.geographic_info" class="mt-3 text-sm sm:text-base text-[#334155] leading-relaxed">
                            {{ village.geographic_info }}
                        </p>
                        <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 bg-white border border-[#E2E8F0] rounded-xl p-6">
                            <div>
                                <dt class="text-xs font-medium text-[#475569]">Sebelah Utara</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ village.north_boundary || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-[#475569]">Sebelah Selatan</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ village.south_boundary || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-[#475569]">Sebelah Timur</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ village.east_boundary || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-[#475569]">Sebelah Barat</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ village.west_boundary || '-' }}</dd>
                            </div>
                            <div v-if="village.area_size_ha">
                                <dt class="text-xs font-medium text-[#475569]">Luas Wilayah</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ village.area_size_ha }} ha</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div v-if="village.social_condition" class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                            <h3 class="text-base font-semibold text-[#0F172A]">Kondisi Sosial</h3>
                            <p class="mt-2 text-sm text-[#475569] leading-relaxed whitespace-pre-line">{{ village.social_condition }}</p>
                        </div>
                        <div v-if="village.economic_condition" class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                            <h3 class="text-base font-semibold text-[#0F172A]">Kondisi Ekonomi</h3>
                            <p class="mt-2 text-sm text-[#475569] leading-relaxed whitespace-pre-line">{{ village.economic_condition }}</p>
                        </div>
                        <div v-if="village.education_condition" class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                            <h3 class="text-base font-semibold text-[#0F172A]">Kondisi Pendidikan</h3>
                            <p class="mt-2 text-sm text-[#475569] leading-relaxed whitespace-pre-line">{{ village.education_condition }}</p>
                        </div>
                        <div v-if="village.natural_resources || village.human_resources" class="bg-white border border-[#E2E8F0] rounded-xl p-5">
                            <h3 class="text-base font-semibold text-[#0F172A]">Potensi SDA dan SDM</h3>
                            <p v-if="village.natural_resources" class="mt-2 text-sm text-[#475569] leading-relaxed">{{ village.natural_resources }}</p>
                            <p v-if="village.human_resources" class="mt-2 text-sm text-[#475569] leading-relaxed">{{ village.human_resources }}</p>
                        </div>
                    </section>
                </div>

                <aside class="lg:col-span-4 space-y-6">
                    <div class="bg-white border border-[#E2E8F0] rounded-xl p-6">
                        <h2 class="text-lg font-bold text-[#0F172A]">Pembagian Wilayah</h2>
                        <dl class="mt-4 grid grid-cols-3 gap-3 text-center">
                            <div class="rounded-lg bg-[#F8FAFC] p-3">
                                <dt class="text-xs text-[#475569]">Dusun</dt>
                                <dd class="mt-0.5 text-xl font-bold text-[#0F172A]">{{ counts.dusuns }}</dd>
                            </div>
                            <div class="rounded-lg bg-[#F8FAFC] p-3">
                                <dt class="text-xs text-[#475569]">RW</dt>
                                <dd class="mt-0.5 text-xl font-bold text-[#0F172A]">{{ counts.rws }}</dd>
                            </div>
                            <div class="rounded-lg bg-[#F8FAFC] p-3">
                                <dt class="text-xs text-[#475569]">RT</dt>
                                <dd class="mt-0.5 text-xl font-bold text-[#0F172A]">{{ counts.rts }}</dd>
                            </div>
                        </dl>

                        <ul v-if="dusuns.length > 0" class="mt-5 divide-y divide-[#E2E8F0] text-sm">
                            <li v-for="dusun in dusuns" :key="dusun.id" class="py-3">
                                <p class="font-semibold text-[#0F172A]">{{ dusun.name }}</p>
                                <p v-if="dusun.head_name" class="text-xs text-[#475569]">Kadus: {{ dusun.head_name }}</p>
                                <p class="text-xs text-[#64748B] mt-0.5">
                                    {{ dusun.rws.length }} RW, {{ dusun.rws.reduce((sum, r) => sum + r.rts.length, 0) }} RT
                                </p>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-sm text-[#475569]">
                            Data pembagian dusun belum diinput.
                        </p>
                    </div>

                    <div v-if="village.demographic_summary" class="bg-[#EFF6FF] border border-[#BFDBFE] rounded-xl p-5">
                        <h2 class="text-sm font-semibold text-[#173B70]">Catatan Demografi</h2>
                        <p class="mt-1.5 text-sm text-[#1E3A8A] leading-relaxed">{{ village.demographic_summary }}</p>
                    </div>
                </aside>
            </div>
        </div>
    </PublicLayout>
</template>
