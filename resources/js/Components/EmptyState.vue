<script setup lang="ts">
defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div class="rounded-lg border border-dashed border-[#CBD5E1] bg-white px-6 py-12 text-center">
        <p class="text-base font-semibold text-[#0F172A]">{{ title }}</p>
        <p class="mt-1.5 text-sm text-[#475569] max-w-md mx-auto">{{ description }}</p>
        <div v-if="$slots.action" class="mt-5 flex justify-center">
            <slot name="action" />
        </div>
    </div>
</template>
