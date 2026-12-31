<script setup lang="ts">
import { ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    title: string;
    message: string;
    confirmLabel?: string;
    cancelLabel?: string;
    danger?: boolean;
}>();

const emit = defineEmits<{
    confirm: [];
    cancel: [];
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
    emit('cancel');
}
</script>

<template>
    <dialog
        ref="dialogRef"
        class="m-auto w-full max-w-md rounded-xl border border-[#E2E8F0] bg-white p-0 text-[#0F172A] shadow-lg backdrop:bg-[#0F172A]/50"
        @cancel="handleCancel"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-[#0F172A]">{{ title }}</h2>
            <p class="mt-2 text-sm text-[#475569] leading-relaxed">{{ message }}</p>
            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button
                    type="button"
                    class="min-h-[44px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] active:bg-[#F1F5F9]"
                    @click="emit('cancel')"
                >
                    {{ cancelLabel ?? 'Batal' }}
                </button>
                <button
                    type="button"
                    class="min-h-[44px] px-4 rounded-lg text-sm font-medium text-white transition-colors"
                    :class="
                        danger
                            ? 'bg-[#DC2626] hover:bg-[#B91C1C] active:bg-[#991B1B]'
                            : 'bg-[#2563EB] hover:bg-[#1D4ED8] active:bg-[#1E40AF]'
                    "
                    @click="emit('confirm')"
                >
                    {{ confirmLabel ?? 'Lanjutkan' }}
                </button>
            </div>
        </div>
    </dialog>
</template>
