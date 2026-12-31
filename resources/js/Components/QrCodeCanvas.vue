<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import QRCode from 'qrcode';

const props = withDefaults(
    defineProps<{
        value: string;
        size?: number;
        label?: string;
    }>(),
    {
        size: 88,
        label: 'Kode QR pelacakan surat',
    },
);

const canvasRef = ref<HTMLCanvasElement | null>(null);

async function renderQr() {
    if (!canvasRef.value || !props.value) return;
    await QRCode.toCanvas(canvasRef.value, props.value, {
        width: props.size,
        margin: 1,
        errorCorrectionLevel: 'M',
        color: {
            dark: '#0F172A',
            light: '#FFFFFF',
        },
    });
}

onMounted(() => {
    void renderQr();
});

watch(() => [props.value, props.size], () => {
    void renderQr();
});
</script>

<template>
    <canvas
        ref="canvasRef"
        :width="size"
        :height="size"
        :aria-label="label"
        role="img"
        class="rounded border border-[#CBD5E1] bg-white shrink-0"
    />
</template>
