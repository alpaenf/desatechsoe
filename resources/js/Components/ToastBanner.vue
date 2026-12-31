<script setup lang="ts">
import { ref, watch } from 'vue';
import { CheckCircle2, AlertCircle, X } from 'lucide-vue-next';

const props = defineProps<{
    success?: string | null;
    error?: string | null;
}>();

const visible = ref(false);
const message = ref('');
const type = ref<'success' | 'error'>('success');

watch(
    () => [props.success, props.error],
    ([success, error]) => {
        if (error) {
            message.value = error;
            type.value = 'error';
            visible.value = true;
        } else if (success) {
            message.value = success;
            type.value = 'success';
            visible.value = true;
        }
    },
    { immediate: true }
);
</script>

<template>
    <div
        v-if="visible && message"
        role="status"
        aria-live="polite"
        class="mb-5 flex items-start justify-between gap-3 rounded-lg border px-4 py-3 text-sm"
        :class="
            type === 'error'
                ? 'bg-[#FEF2F2] border-[#FECACA] text-[#B91C1C]'
                : 'bg-[#F0FDF4] border-[#BBF7D0] text-[#15803D]'
        "
    >
        <div class="flex items-start gap-2.5 min-w-0">
            <AlertCircle v-if="type === 'error'" class="w-5 h-5 shrink-0 mt-0.5" aria-hidden="true" />
            <CheckCircle2 v-else class="w-5 h-5 shrink-0 mt-0.5" aria-hidden="true" />
            <p class="font-medium break-words">{{ message }}</p>
        </div>
        <button
            type="button"
            class="min-w-[32px] min-h-[32px] -mr-1 -mt-0.5 inline-flex items-center justify-center rounded-md hover:bg-black/5 shrink-0"
            aria-label="Tutup pemberitahuan"
            @click="visible = false"
        >
            <X class="w-4 h-4" aria-hidden="true" />
        </button>
    </div>
</template>
