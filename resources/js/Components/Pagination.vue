<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();

function cleanLabel(label: string): string {
    return label
        .replace(/&laquo;\s*Previous/i, 'Sebelumnya')
        .replace(/Next\s*&raquo;/i, 'Berikutnya')
        .replace('&laquo;', '‹')
        .replace('&raquo;', '›');
}
</script>

<template>
    <nav
        v-if="links && links.length > 3"
        aria-label="Navigasi halaman"
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4"
    >
        <p v-if="total !== undefined && from && to" class="text-sm text-[#475569]">
            Menampilkan {{ from }} sampai {{ to }} dari {{ total }} data
        </p>
        <div class="flex flex-wrap items-center gap-1.5">
            <template v-for="(link, index) in links" :key="index">
                <span
                    v-if="!link.url"
                    class="min-h-[40px] px-3 inline-flex items-center justify-center rounded-md text-sm border border-[#E2E8F0] text-[#64748B] bg-[#F8FAFC]"
                    aria-disabled="true"
                >
                    {{ cleanLabel(link.label) }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="min-h-[40px] px-3 inline-flex items-center justify-center rounded-md text-sm font-medium border transition-colors"
                    :class="
                        link.active
                            ? 'bg-[#2563EB] text-white border-[#2563EB]'
                            : 'bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]'
                    "
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ cleanLabel(link.label) }}
                </Link>
            </template>
        </div>
    </nav>
</template>
