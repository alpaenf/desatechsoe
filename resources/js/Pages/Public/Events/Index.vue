<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Calendar, MapPin, User } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { eventStatusLabel, formatDate, formatTime } from '@/utils/format';
import type { Paginated, VillageEvent } from '@/types';

defineProps<{
    events: Paginated<VillageEvent>;
    filters: { status: string };
}>();

const statuses = ['upcoming', 'ongoing', 'completed', 'cancelled'];

function filterStatus(status: string) {
    router.get('/agenda', { status: status || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout title="Agenda Kegiatan Desa">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7">
                <h1 class="text-3xl font-bold text-[#0F172A]">Agenda Kegiatan</h1>
                <p class="mt-2 text-base text-[#475569]">Jadwal rapat, pelayanan luar kantor, dan kegiatan desa.</p>

                <div class="mt-6 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                        :class="!filters.status ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                        @click="filterStatus('')"
                    >
                        Semua Status
                    </button>
                    <button
                        v-for="status in statuses"
                        :key="status"
                        type="button"
                        class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                        :class="filters.status === status ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                        @click="filterStatus(status)"
                    >
                        {{ eventStatusLabel(status) }}
                    </button>
                </div>
            </header>

            <div v-if="events.data.length > 0" class="mt-8 space-y-4">
                <article
                    v-for="ev in events.data"
                    :key="ev.id"
                    class="bg-white border border-[#E2E8F0] rounded-xl p-5 sm:p-6"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            :label="eventStatusLabel(ev.status)"
                            :tone="ev.status === 'ongoing' ? 'success' : ev.status === 'cancelled' ? 'danger' : ev.status === 'completed' ? 'neutral' : 'info'"
                        />
                    </div>
                    <h2 class="mt-3 text-xl font-bold text-[#0F172A]">
                        <Link :href="`/agenda/${ev.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                            {{ ev.title }}
                        </Link>
                    </h2>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-[#475569]">
                        <span class="inline-flex items-center gap-1.5">
                            <Calendar class="w-4 h-4 text-[#64748B]" aria-hidden="true" />
                            <span>
                                {{ formatDate(ev.start_date) }}
                                <template v-if="ev.start_time"> · {{ formatTime(ev.start_time) }}</template>
                                <template v-if="ev.end_time"> - {{ formatTime(ev.end_time) }}</template>
                                <template v-if="ev.start_time"> WIB</template>
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <MapPin class="w-4 h-4 text-[#64748B]" aria-hidden="true" />
                            <span>{{ ev.location }}</span>
                        </span>
                        <span v-if="ev.person_in_charge" class="inline-flex items-center gap-1.5">
                            <User class="w-4 h-4 text-[#64748B]" aria-hidden="true" />
                            <span>PJ: {{ ev.person_in_charge }}</span>
                        </span>
                    </div>
                    <p v-if="ev.description" class="mt-3 text-sm text-[#475569] line-clamp-2">{{ ev.description }}</p>
                </article>
            </div>

            <div v-else class="mt-8">
                <EmptyState
                    title="Belum ada agenda kegiatan"
                    description="Tidak ada kegiatan tercatat untuk status yang dipilih."
                />
            </div>

            <Pagination :links="events.links" :from="events.from" :to="events.to" :total="events.total" />
        </div>
    </PublicLayout>
</template>
