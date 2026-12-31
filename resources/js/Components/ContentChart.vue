<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import {
    Chart,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

const props = defineProps<{
    labels: string[];
    posts: number[];
    announcements: number[];
    events: number[];
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

function renderChart() {
    if (!canvasRef.value) return;

    if (chartInstance) {
        chartInstance.destroy();
    }

    chartInstance = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: 'Berita',
                    data: props.posts,
                    backgroundColor: '#2563EB',
                    borderRadius: 4,
                },
                {
                    label: 'Pengumuman',
                    data: props.announcements,
                    backgroundColor: '#173B70',
                    borderRadius: 4,
                },
                {
                    label: 'Agenda',
                    data: props.events,
                    backgroundColor: '#64748B',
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
                    ticks: {
                        precision: 0,
                        color: '#475569',
                    },
                    grid: {
                        color: '#E2E8F0',
                    },
                },
                x: {
                    ticks: {
                        color: '#475569',
                    },
                    grid: {
                        display: false,
                    },
                },
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#0F172A',
                        usePointStyle: true,
                    },
                },
            },
        },
    });
}

onMounted(renderChart);
watch(() => [props.labels, props.posts, props.announcements, props.events], renderChart, {
    deep: true,
});
onUnmounted(() => {
    chartInstance?.destroy();
});
</script>

<template>
    <div class="relative h-64 w-full">
        <canvas ref="canvasRef" role="img" aria-label="Grafik publikasi berita, pengumuman, dan agenda per bulan" />
    </div>
</template>
