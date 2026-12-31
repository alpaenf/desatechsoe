<script setup lang="ts">
import { Newspaper } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        src: string | null | undefined;
        alt: string;
        aspectClass?: string;
        compact?: boolean;
        eager?: boolean;
    }>(),
    {
        aspectClass: 'aspect-[16/9]',
        compact: false,
        eager: false,
    },
);
</script>

<template>
    <div
        class="relative overflow-hidden bg-[#EFF6FF] shrink-0"
        :class="aspectClass"
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : 'auto'"
            class="w-full h-full object-cover"
        />
        <div
            v-else
            class="relative w-full h-full flex flex-col items-center justify-center gap-1.5 text-[#173B70]/70 bg-gradient-to-br from-[#EFF6FF] via-[#E2E8F0]/70 to-[#DBEAFE]"
            aria-hidden="true"
        >
            <div class="desa-batik-layer desa-batik-light opacity-70" />
            <Newspaper
                class="relative z-10"
                :class="compact ? 'w-6 h-6' : 'w-10 h-10'"
                :stroke-width="1.5"
            />
            <span v-if="!compact" class="relative z-10 text-xs font-medium text-[#173B70]/80">
                Foto belum diunggah
            </span>
        </div>
    </div>
</template>
