<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Pin } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { announcementCategoryLabel, formatDate } from '@/utils/format';
import type { Announcement } from '@/types';

defineProps<{
    announcement: Announcement;
}>();
</script>

<template>
    <PublicLayout :title="announcement.title">
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <Link
                href="/pengumuman"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-[#475569] hover:text-[#0F172A]"
            >
                <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                <span>Kembali ke daftar pengumuman</span>
            </Link>

            <header class="mt-6 pb-6 border-b border-[#E2E8F0]">
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge
                        :label="announcementCategoryLabel(announcement.category)"
                        :tone="announcement.category === 'darurat' ? 'danger' : 'info'"
                    />
                    <span v-if="announcement.is_pinned" class="inline-flex items-center gap-1 text-xs font-medium text-[#B45309]">
                        <Pin class="w-3.5 h-3.5" aria-hidden="true" />
                        Disematkan
                    </span>
                    <span class="text-sm text-[#475569]">{{ formatDate(announcement.published_at, true) }}</span>
                </div>
                <h1 class="mt-4 text-3xl font-bold text-[#0F172A]">{{ announcement.title }}</h1>
                <p v-if="announcement.expires_at" class="mt-2 text-sm text-[#475569]">
                    Berlaku sampai {{ formatDate(announcement.expires_at) }}
                </p>
            </header>

            <div class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 text-base text-[#334155] leading-relaxed whitespace-pre-line">
                {{ announcement.content }}
            </div>
        </article>
    </PublicLayout>
</template>
