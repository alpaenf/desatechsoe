<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Calendar, MapPin, User } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { eventStatusLabel, formatDate, formatTime } from '@/utils/format';
import type { VillageEvent } from '@/types';

defineProps<{
    event: VillageEvent;
}>();
</script>

<template>
    <PublicLayout :title="event.title">
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <Link href="/agenda" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#475569] hover:text-[#0F172A]">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                <span>Kembali ke daftar agenda</span>
            </Link>

            <header class="mt-6 pb-6 border-b border-[#E2E8F0]">
                <StatusBadge
                    :label="eventStatusLabel(event.status)"
                    :tone="event.status === 'ongoing' ? 'success' : event.status === 'cancelled' ? 'danger' : event.status === 'completed' ? 'neutral' : 'info'"
                />
                <h1 class="mt-4 text-3xl font-bold text-[#0F172A]">{{ event.title }}</h1>

                <dl class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 bg-white border border-[#E2E8F0] rounded-xl p-5">
                    <div>
                        <dt class="text-xs font-medium text-[#475569] flex items-center gap-1.5">
                            <Calendar class="w-4 h-4" aria-hidden="true" /> Tanggal & Waktu
                        </dt>
                        <dd class="mt-1 text-sm font-semibold text-[#0F172A]">
                            {{ formatDate(event.start_date) }}
                            <template v-if="event.end_date && event.end_date !== event.start_date">
                                s.d. {{ formatDate(event.end_date) }}
                            </template>
                            <p v-if="event.start_time" class="text-xs font-normal text-[#475569] mt-0.5">
                                {{ formatTime(event.start_time) }}
                                <template v-if="event.end_time"> - {{ formatTime(event.end_time) }}</template>
                                WIB
                            </p>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-[#475569] flex items-center gap-1.5">
                            <MapPin class="w-4 h-4" aria-hidden="true" /> Lokasi
                        </dt>
                        <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ event.location }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-[#475569] flex items-center gap-1.5">
                            <User class="w-4 h-4" aria-hidden="true" /> Penanggung Jawab
                        </dt>
                        <dd class="mt-1 text-sm font-semibold text-[#0F172A]">{{ event.person_in_charge || '-' }}</dd>
                    </div>
                </dl>
            </header>

            <div class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 text-base text-[#334155] leading-relaxed whitespace-pre-line">
                {{ event.description || 'Rincian kegiatan belum ditambahkan.' }}
            </div>
        </article>
    </PublicLayout>
</template>
