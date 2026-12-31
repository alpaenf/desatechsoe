<script setup lang="ts">
import { initials } from '@/utils/format';

defineProps<{
    name: string;
    logoUrl?: string | null;
    size?: 'sm' | 'md' | 'lg';
    inverse?: boolean;
}>();
</script>

<template>
    <div
        class="shrink-0 overflow-hidden rounded-lg flex items-center justify-center font-semibold tracking-tight select-none"
        :class="[
            size === 'lg' ? 'w-12 h-12 text-base' : size === 'sm' ? 'w-8 h-8 text-xs' : 'w-10 h-10 text-sm',
            logoUrl
                ? 'bg-white border border-[#E2E8F0]'
                : inverse
                    ? 'bg-white/15 text-white border border-white/25'
                    : 'bg-[#173B70] text-white',
        ]"
    >
        <img
            v-if="logoUrl"
            :src="logoUrl"
            :alt="`Logo ${name}`"
            width="48"
            height="48"
            class="w-full h-full object-contain p-1"
        />
        <span v-else aria-hidden="true">{{ initials(name) }}</span>
    </div>
</template>
