<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    tone?: 'neutral' | 'info' | 'success' | 'warning' | 'danger';
}>();

const toneClasses = computed(() => {
    switch (props.tone) {
        case 'success':
            return 'bg-[#F0FDF4] text-[#15803D] border-[#BBF7D0]';
        case 'warning':
            return 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]';
        case 'danger':
            return 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]';
        case 'info':
            return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]';
        default:
            return 'bg-[#F1F5F9] text-[#334155] border-[#E2E8F0]';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-md border whitespace-nowrap"
        :class="toneClasses"
    >
        {{ label }}
    </span>
</template>
