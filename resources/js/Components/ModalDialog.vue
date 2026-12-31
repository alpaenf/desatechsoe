<script setup lang="ts">
import { ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps<{
    open: boolean;
    title: string;
    maxWidth?: 'md' | 'lg' | '2xl' | '4xl';
}>();

const emit = defineEmits<{
    close: [];
}>();

const dialogRef = ref<HTMLDialogElement | null>(null);

watch(
    () => props.open,
    (isOpen) => {
        const el = dialogRef.value;
        if (!el) return;
        if (isOpen && !el.open) {
            el.showModal();
        } else if (!isOpen && el.open) {
            el.close();
        }
    }
);

function handleCancel(event: Event) {
    event.preventDefault();
    emit('close');
}
</script>

<template>
    <dialog
        ref="dialogRef"
        class="m-auto w-[calc(100%-2rem)] rounded-xl border border-[#E2E8F0] bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-[#0F172A]/50"
        :class="
            maxWidth === '4xl'
                ? 'max-w-4xl'
                : maxWidth === '2xl'
                    ? 'max-w-2xl'
                    : maxWidth === 'lg'
                        ? 'max-w-lg'
                        : 'max-w-md'
        "
        @cancel="handleCancel"
    >
        <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-lg font-semibold text-[#0F172A]">{{ title }}</h2>
            <button
                type="button"
                class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center rounded-lg text-[#475569] hover:bg-[#F1F5F9]"
                aria-label="Tutup dialog"
                @click="emit('close')"
            >
                <X class="w-5 h-5" aria-hidden="true" />
            </button>
        </div>
        <div class="p-6 max-h-[80vh] overflow-y-auto">
            <slot />
        </div>
    </dialog>
</template>
