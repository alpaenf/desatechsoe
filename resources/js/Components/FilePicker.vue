<script setup lang="ts">
import { computed, ref } from 'vue';
import { Upload, FileText, X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        id: string;
        accept?: string;
        multiple?: boolean;
        required?: boolean;
        maxFiles?: number;
        buttonLabel?: string;
        hint?: string;
    }>(),
    {
        accept: undefined,
        multiple: false,
        required: false,
        maxFiles: 3,
        buttonLabel: 'Pilih Berkas',
        hint: undefined,
    }
);

const emit = defineEmits<{
    change: [files: File[]];
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const selectedFiles = ref<File[]>([]);

const emptyText = computed(() =>
    props.multiple ? 'Belum ada berkas yang dipilih' : 'Belum ada berkas dipilih'
);

function formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function triggerPicker() {
    inputRef.value?.click();
}

function handleChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = input.files ? Array.from(input.files) : [];
    selectedFiles.value = props.multiple ? files.slice(0, props.maxFiles) : files.slice(0, 1);
    emit('change', selectedFiles.value);
}

function removeFile(index: number) {
    selectedFiles.value = selectedFiles.value.filter((_, i) => i !== index);
    if (inputRef.value && selectedFiles.value.length === 0) {
        inputRef.value.value = '';
    }
    emit('change', selectedFiles.value);
}
</script>

<template>
    <div class="@container rounded-xl border border-dashed border-[#94A3B8] bg-[#F8FAFC] p-3.5 sm:p-4 space-y-2.5">
        <input
            :id="id"
            ref="inputRef"
            type="file"
            :accept="accept"
            :multiple="multiple"
            :required="required && selectedFiles.length === 0"
            class="sr-only"
            @change="handleChange"
        />

        <div class="flex flex-col @[360px]:flex-row @[360px]:items-center gap-2.5">
            <button
                type="button"
                class="min-h-[44px] w-full @[360px]:w-auto px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] active:bg-[#1E40AF] inline-flex items-center justify-center gap-2 shrink-0 whitespace-nowrap transition-colors"
                @click="triggerPicker"
            >
                <Upload class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ buttonLabel }}</span>
            </button>
            <p class="text-xs @[360px]:text-sm text-[#475569] text-center @[360px]:text-left leading-snug">
                <template v-if="selectedFiles.length === 0">{{ emptyText }}</template>
                <template v-else>{{ selectedFiles.length }} berkas dipilih</template>
            </p>
        </div>

        <ul v-if="selectedFiles.length > 0" class="space-y-2">
            <li
                v-for="(file, idx) in selectedFiles"
                :key="`${file.name}-${idx}`"
                class="flex items-center justify-between gap-3 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <FileText class="w-4 h-4 text-[#173B70] shrink-0" aria-hidden="true" />
                    <span class="font-medium text-[#0F172A] truncate">{{ file.name }}</span>
                    <span class="text-xs text-[#64748B] shrink-0">({{ formatSize(file.size) }})</span>
                </div>
                <button
                    type="button"
                    class="min-h-[32px] px-2.5 inline-flex items-center gap-1 rounded-md text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2] shrink-0"
                    :aria-label="`Hapus berkas ${file.name}`"
                    @click="removeFile(idx)"
                >
                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Hapus</span>
                </button>
            </li>
        </ul>

        <p v-if="hint" class="text-xs text-[#64748B] leading-relaxed">{{ hint }}</p>
    </div>
</template>
