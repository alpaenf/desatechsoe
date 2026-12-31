<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

export interface HeroSlide {
    id: string;
    kicker: string;
    title: string;
    subtitle: string;
    imageUrl?: string | null;
    bgClass?: string;
    primaryLabel: string;
    primaryHref: string;
    secondaryLabel?: string;
    secondaryHref?: string;
}

const props = withDefaults(
    defineProps<{
        slides: HeroSlide[];
        intervalMs?: number;
    }>(),
    {
        intervalMs: 4500,
    },
);

const activeIndex = ref(0);
let timer: number | null = null;
let touchStartX = 0;

const totalSlides = computed(() => props.slides.length);
const hasMultiple = computed(() => totalSlides.value > 1);

function stopTimer() {
    if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
    }
}

function startTimer() {
    stopTimer();
    if (!hasMultiple.value) {
        return;
    }
    timer = window.setInterval(() => {
        activeIndex.value = (activeIndex.value + 1) % totalSlides.value;
    }, props.intervalMs);
}

function goTo(index: number) {
    if (!totalSlides.value) return;
    activeIndex.value = (index + totalSlides.value) % totalSlides.value;
    startTimer();
}

function next() {
    goTo(activeIndex.value + 1);
}

function prev() {
    goTo(activeIndex.value - 1);
}

function onTouchStart(event: TouchEvent) {
    touchStartX = event.changedTouches[0]?.clientX ?? 0;
}

function onTouchEnd(event: TouchEvent) {
    const endX = event.changedTouches[0]?.clientX ?? 0;
    const diff = endX - touchStartX;
    if (Math.abs(diff) > 45 && hasMultiple.value) {
        if (diff < 0) next();
        else prev();
    }
}

watch(totalSlides, () => {
    if (activeIndex.value >= totalSlides.value) {
        activeIndex.value = 0;
    }
    startTimer();
});

onMounted(() => {
    startTimer();
});

onBeforeUnmount(() => {
    stopTimer();
});
</script>

<template>
    <div
        role="region"
        aria-roledescription="carousel"
        aria-label="Sorotan Portal Desa"
        class="relative rounded-2xl overflow-hidden bg-[#0F172A] shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]"
        tabindex="0"
        @keydown.left.prevent="prev"
        @keydown.right.prevent="next"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <!-- Full-bleed crossfading background layer (spans slide text + footer strip) -->
        <div
            v-for="(slide, index) in slides"
            :key="`bg-${slide.id}`"
            aria-hidden="true"
            class="absolute inset-0 transition-opacity duration-700 ease-in-out"
            :class="[
                index === activeIndex ? 'opacity-100 z-0' : 'opacity-0 z-0 pointer-events-none',
                !slide.imageUrl ? (slide.bgClass || 'bg-[#173B70]') : 'bg-[#0F172A]',
            ]"
        >
            <img
                v-if="slide.imageUrl"
                :src="slide.imageUrl"
                :alt="slide.title"
                width="1600"
                height="640"
                :fetchpriority="index === 0 ? 'high' : 'auto'"
                :loading="index === 0 ? 'eager' : 'lazy'"
                class="absolute inset-0 w-full h-full object-cover"
            />
            <div v-else class="desa-batik-layer desa-batik-dark" />

            <div
                class="absolute inset-0"
                :class="
                    slide.imageUrl
                        ? 'bg-gradient-to-r from-[#0F172A]/85 via-[#0F172A]/55 to-[#0F172A]/18'
                        : 'bg-gradient-to-r from-[#0F172A]/55 via-[#0F172A]/25 to-transparent'
                "
            />
        </div>

        <!-- Stacked slide foreground content -->
        <div class="relative z-10 grid min-h-[200px] sm:min-h-[290px] lg:min-h-[350px]">
            <div
                v-for="(slide, index) in slides"
                :key="slide.id"
                role="group"
                aria-roledescription="slide"
                :aria-label="`${index + 1} dari ${totalSlides}: ${slide.title}`"
                :aria-hidden="index !== activeIndex"
                class="col-start-1 row-start-1 flex transition-opacity duration-700 ease-in-out"
                :class="index === activeIndex ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'"
            >
                <div class="relative z-10 w-full flex flex-col justify-center px-5 py-6 sm:px-10 sm:py-10 lg:px-14 lg:py-12 max-w-2xl">
                    <p class="text-[11px] sm:text-sm font-semibold text-[#BFDBFE] tracking-wide">
                        {{ slide.kicker }}
                    </p>

                    <h1
                        v-if="index === 0"
                        class="mt-1.5 sm:mt-2 text-xl sm:text-3xl lg:text-5xl font-bold tracking-tight text-white leading-[1.15]"
                    >
                        {{ slide.title }}
                    </h1>
                    <h2
                        v-else
                        class="mt-1.5 sm:mt-2 text-xl sm:text-3xl lg:text-5xl font-bold tracking-tight text-white leading-[1.15]"
                    >
                        {{ slide.title }}
                    </h2>

                    <p class="mt-2 sm:mt-3 text-xs sm:text-base lg:text-lg text-[#F1F5F9] leading-relaxed max-w-2xl line-clamp-2 sm:line-clamp-none">
                        {{ slide.subtitle }}
                    </p>

                    <div class="mt-4 sm:mt-6 flex flex-wrap items-center gap-2 sm:gap-3">
                        <Link
                            :href="slide.primaryHref"
                            :tabindex="index === activeIndex ? 0 : -1"
                            class="min-h-[44px] px-4 sm:px-5 inline-flex items-center justify-center rounded-lg bg-white text-[#173B70] text-xs sm:text-sm font-semibold hover:bg-[#EFF6FF] transition-colors"
                        >
                            {{ slide.primaryLabel }}
                        </Link>
                        <Link
                            v-if="slide.secondaryLabel && slide.secondaryHref"
                            :href="slide.secondaryHref"
                            :tabindex="index === activeIndex ? 0 : -1"
                            class="min-h-[44px] px-4 sm:px-5 inline-flex items-center justify-center rounded-lg border border-white/60 bg-black/30 text-white text-xs sm:text-sm font-semibold hover:bg-black/50 transition-colors"
                        >
                            {{ slide.secondaryLabel }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative z-20">
            <slot name="footer" />
        </div>
    </div>
</template>
