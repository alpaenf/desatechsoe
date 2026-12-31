<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import {
    Chart,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const props = defineProps<{
    items: Array<{ label: string; count: number }>;
    color?: string;
    label?: string;
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let instance: Chart | null = null;

function render() {
    if (!canvasRef.value) return;
    if (instance) instance.destroy();

    instance = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels: props.items.map((i) => i.label),
            datasets: [
                {
                    label: props.label ?? 'Jumlah',
                    data: props.items.map((i) => i.count),
                    backgroundColor: props.color ?? '#2563EB',
                    borderRadius: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: '#475569' },
                    grid: { color: '#E2E8F0' },
                },
                x: {
                    ticks: { color: '#475569' },
                    grid: { display: false },
                },
            },
            plugins: {
                legend: { display: false },
            },
        },
    });
}

onMounted(render);
watch(() => props.items, render, { deep: true });
onUnmounted(() => instance?.destroy());
</script>

<template>
    <div class="relative h-56 w-full">
        <canvas ref="canvasRef" role="img" :aria-label="label ?? 'Grafik distribusi data'" />
    </div>
</template>
