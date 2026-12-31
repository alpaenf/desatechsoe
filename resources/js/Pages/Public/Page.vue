<script setup lang="ts">
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { formatDate } from '@/utils/format';
import type { StaticPage } from '@/types';

defineProps<{
    page: StaticPage;
}>();
</script>

<template>
    <PublicLayout :title="page.meta_title || page.title" :description="page.meta_description || undefined">
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <header class="pb-6 border-b border-[#E2E8F0]">
                <h1 class="text-3xl font-bold text-[#0F172A]">{{ page.title }}</h1>
                <p class="mt-2 text-xs text-[#64748B]">Terakhir diperbarui {{ formatDate(page.updated_at) }}</p>
            </header>
            <div class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8">
                <div class="text-base text-[#334155] leading-relaxed whitespace-pre-line">
                    {{ page.content }}
                </div>
            </div>
        </article>
    </PublicLayout>
</template>
