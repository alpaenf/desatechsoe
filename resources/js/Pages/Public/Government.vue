<script setup lang="ts">
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { initials, positionGroupLabel } from '@/utils/format';
import type { Institution, Official } from '@/types';

defineProps<{
    officials: Official[];
    institutions: Institution[];
}>();
</script>

<template>
    <PublicLayout title="Pemerintahan dan Lembaga Desa">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-8 border-b border-[#E2E8F0]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Pemerintahan Desa</h1>
                <p class="mt-2 text-base text-[#475569]">
                    Struktur aparatur pemerintah desa dan lembaga kemasyarakatan yang aktif.
                </p>
            </header>

            <section class="mt-10">
                <h2 class="text-2xl font-bold text-[#0F172A] mb-5">Perangkat Desa</h2>

                <div v-if="officials.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <article
                        v-for="person in officials"
                        :key="person.id"
                        class="bg-white border border-[#E2E8F0] rounded-xl p-5"
                    >
                        <div class="flex items-start gap-4">
                            <div class="w-16 h-16 rounded-lg overflow-hidden shrink-0 bg-[#EFF6FF] flex items-center justify-center">
                                <img
                                    v-if="person.photo_url"
                                    :src="person.photo_url"
                                    :alt="person.name"
                                    width="64"
                                    height="64"
                                    loading="lazy"
                                    class="w-full h-full object-cover"
                                />
                                <span v-else class="text-base font-bold text-[#173B70]" aria-hidden="true">
                                    {{ initials(person.name) }}
                                </span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#1D4ED8]">
                                    {{ positionGroupLabel(person.position_group) }}
                                </p>
                                <h3 class="mt-0.5 text-base font-bold text-[#0F172A]">{{ person.name }}</h3>
                                <p class="text-sm text-[#475569]">{{ person.position }}</p>
                            </div>
                        </div>
                        <dl class="mt-4 pt-4 border-t border-[#E2E8F0] space-y-1.5 text-xs text-[#475569]">
                            <div v-if="person.term_period" class="flex justify-between gap-2">
                                <dt>Masa Jabatan</dt>
                                <dd class="font-medium text-[#0F172A] text-right">{{ person.term_period }}</dd>
                            </div>
                            <div v-if="person.phone_public" class="flex justify-between gap-2">
                                <dt>Kontak</dt>
                                <dd class="font-medium text-[#0F172A]">{{ person.phone_public }}</dd>
                            </div>
                        </dl>
                        <p v-if="person.duties" class="mt-3 text-sm text-[#475569] leading-relaxed">
                            {{ person.duties }}
                        </p>
                    </article>
                </div>
                <EmptyState
                    v-else
                    title="Belum ada data perangkat desa"
                    description="Tambahkan struktur aparatur desa melalui dashboard admin pada menu Perangkat Desa."
                />
            </section>

            <section class="mt-14 pt-10 border-t border-[#E2E8F0]">
                <h2 class="text-2xl font-bold text-[#0F172A] mb-5">Lembaga Kemasyarakatan</h2>

                <div v-if="institutions.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <article
                        v-for="inst in institutions"
                        :key="inst.id"
                        class="bg-white border border-[#E2E8F0] rounded-xl p-6"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold text-[#0F172A]">
                                    {{ inst.name }}
                                    <span v-if="inst.acronym" class="text-[#475569] font-medium">({{ inst.acronym }})</span>
                                </h3>
                                <p v-if="inst.head_name" class="mt-1 text-sm text-[#475569]">
                                    Ketua: {{ inst.head_name }}
                                </p>
                            </div>
                            <span v-if="inst.member_count" class="text-xs font-medium text-[#1D4ED8] bg-[#EFF6FF] px-2.5 py-1 rounded-md whitespace-nowrap">
                                {{ inst.member_count }} anggota
                            </span>
                        </div>
                        <p v-if="inst.description" class="mt-3 text-sm text-[#334155] leading-relaxed">
                            {{ inst.description }}
                        </p>
                        <div v-if="inst.work_program" class="mt-4 pt-3 border-t border-[#E2E8F0]">
                            <p class="text-xs font-semibold text-[#0F172A]">Program Kerja</p>
                            <p class="mt-1 text-sm text-[#475569] whitespace-pre-line">{{ inst.work_program }}</p>
                        </div>
                    </article>
                </div>
                <EmptyState
                    v-else
                    title="Belum ada data lembaga desa"
                    description="Lembaga kemasyarakatan seperti BPD, LPMD, PKK, dan Karang Taruna dapat ditambahkan melalui dashboard admin."
                />
            </section>
        </div>
    </PublicLayout>
</template>
