<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Accessibility, X, RotateCcw, MessageCircle, FileCheck2, Search } from 'lucide-vue-next';
import type { SharedProps } from '@/types';

type TextScale = 'normal' | 'large' | 'xlarge';

interface A11yPrefs {
    textScale: TextScale;
    highContrast: boolean;
    underlineLinks: boolean;
    reduceMotion: boolean;
}

const STORAGE_KEY = 'desa_ciwuni_a11y';

const page = usePage<SharedProps>();
const tenant = computed(() => page.props.tenant);

const open = ref(false);
const panelRef = ref<HTMLDivElement | null>(null);

const prefs = ref<A11yPrefs>({
    textScale: 'normal',
    highContrast: false,
    underlineLinks: false,
    reduceMotion: false,
});

const whatsappLink = computed(() => {
    const clean = tenant.value?.whatsapp_number?.replace(/\D/g, '') ?? '';
    return clean ? `https://wa.me/${clean}` : null;
});

const hasActivePrefs = computed(
    () =>
        prefs.value.textScale !== 'normal' ||
        prefs.value.highContrast ||
        prefs.value.underlineLinks ||
        prefs.value.reduceMotion
);

function applyPrefs() {
    const root = document.documentElement;

    const sizeMap: Record<TextScale, string> = {
        normal: '100%',
        large: '112.5%',
        xlarge: '125%',
    };
    root.style.fontSize = sizeMap[prefs.value.textScale];
    root.classList.toggle('desa-high-contrast', prefs.value.highContrast);
    root.classList.toggle('desa-underline-links', prefs.value.underlineLinks);
    root.classList.toggle('desa-reduce-motion', prefs.value.reduceMotion);

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs.value));
    } catch {
        // ignore storage errors in restricted browsing modes
    }
}

function setTextScale(scale: TextScale) {
    prefs.value.textScale = scale;
    applyPrefs();
}

function togglePref(key: 'highContrast' | 'underlineLinks' | 'reduceMotion') {
    prefs.value[key] = !prefs.value[key];
    applyPrefs();
}

function resetPrefs() {
    prefs.value = {
        textScale: 'normal',
        highContrast: false,
        underlineLinks: false,
        reduceMotion: false,
    };
    applyPrefs();
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape' && open.value) {
        open.value = false;
    }
}

function handleClickOutside(event: MouseEvent) {
    if (open.value && panelRef.value && !panelRef.value.contains(event.target as Node)) {
        open.value = false;
    }
}

onMounted(() => {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) {
            const parsed = JSON.parse(saved) as Partial<A11yPrefs>;
            if (parsed.textScale === 'normal' || parsed.textScale === 'large' || parsed.textScale === 'xlarge') {
                prefs.value.textScale = parsed.textScale;
            }
            prefs.value.highContrast = Boolean(parsed.highContrast);
            prefs.value.underlineLinks = Boolean(parsed.underlineLinks);
            prefs.value.reduceMotion = Boolean(parsed.reduceMotion);
        }
    } catch {
        // ignore invalid saved data
    }
    applyPrefs();
    document.addEventListener('keydown', handleKeydown);
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="panelRef" class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3">
        <div
            v-if="open"
            role="dialog"
            aria-label="Pengaturan aksesibilitas dan bantuan cepat"
            class="w-[min(22rem,calc(100vw-2.5rem))] rounded-2xl border border-[#CBD5E1] bg-white text-[#0F172A] shadow-2xl overflow-hidden"
        >
            <div class="px-5 py-4 bg-[#173B70] text-white flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold leading-tight">Aksesibilitas & Bantuan</h2>
                    <p class="text-xs text-[#CBD5E1] mt-0.5">Sesuaikan tampilan agar lebih nyaman dibaca</p>
                </div>
                <button
                    type="button"
                    class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-white hover:bg-white/15"
                    aria-label="Tutup panel aksesibilitas"
                    @click="open = false"
                >
                    <X class="w-5 h-5" aria-hidden="true" />
                </button>
            </div>

            <div class="p-4 space-y-4 max-h-[70vh] overflow-y-auto">
                <div>
                    <p class="text-xs font-bold text-[#0F172A] mb-2">Ukuran Huruf</p>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            class="min-h-[42px] px-2 rounded-lg border text-xs font-semibold transition-colors"
                            :class="
                                prefs.textScale === 'normal'
                                    ? 'bg-[#173B70] text-white border-[#173B70]'
                                    : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                            "
                            :aria-pressed="prefs.textScale === 'normal'"
                            @click="setTextScale('normal')"
                        >
                            Normal
                        </button>
                        <button
                            type="button"
                            class="min-h-[42px] px-2 rounded-lg border text-sm font-semibold transition-colors"
                            :class="
                                prefs.textScale === 'large'
                                    ? 'bg-[#173B70] text-white border-[#173B70]'
                                    : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                            "
                            :aria-pressed="prefs.textScale === 'large'"
                            @click="setTextScale('large')"
                        >
                            Besar
                        </button>
                        <button
                            type="button"
                            class="min-h-[42px] px-2 rounded-lg border text-sm font-bold transition-colors"
                            :class="
                                prefs.textScale === 'xlarge'
                                    ? 'bg-[#173B70] text-white border-[#173B70]'
                                    : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                            "
                            :aria-pressed="prefs.textScale === 'xlarge'"
                            @click="setTextScale('xlarge')"
                        >
                            A+
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="text-xs font-bold text-[#0F172A]">Kenyamanan Baca</p>

                    <button
                        type="button"
                        role="switch"
                        :aria-checked="prefs.highContrast"
                        class="w-full min-h-[44px] px-3.5 rounded-lg border flex items-center justify-between gap-3 text-sm font-medium transition-colors text-left"
                        :class="
                            prefs.highContrast
                                ? 'bg-[#0F172A] text-white border-[#0F172A]'
                                : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                        "
                        @click="togglePref('highContrast')"
                    >
                        <span>Kontras Tinggi</span>
                        <span class="text-xs font-bold">{{ prefs.highContrast ? 'Aktif' : 'Mati' }}</span>
                    </button>

                    <button
                        type="button"
                        role="switch"
                        :aria-checked="prefs.underlineLinks"
                        class="w-full min-h-[44px] px-3.5 rounded-lg border flex items-center justify-between gap-3 text-sm font-medium transition-colors text-left"
                        :class="
                            prefs.underlineLinks
                                ? 'bg-[#173B70] text-white border-[#173B70]'
                                : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                        "
                        @click="togglePref('underlineLinks')"
                    >
                        <span>Garis Bawah Tautan</span>
                        <span class="text-xs font-bold">{{ prefs.underlineLinks ? 'Aktif' : 'Mati' }}</span>
                    </button>

                    <button
                        type="button"
                        role="switch"
                        :aria-checked="prefs.reduceMotion"
                        class="w-full min-h-[44px] px-3.5 rounded-lg border flex items-center justify-between gap-3 text-sm font-medium transition-colors text-left"
                        :class="
                            prefs.reduceMotion
                                ? 'bg-[#173B70] text-white border-[#173B70]'
                                : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'
                        "
                        @click="togglePref('reduceMotion')"
                    >
                        <span>Kurangi Animasi</span>
                        <span class="text-xs font-bold">{{ prefs.reduceMotion ? 'Aktif' : 'Mati' }}</span>
                    </button>
                </div>

                <button
                    v-if="hasActivePrefs"
                    type="button"
                    class="w-full min-h-[40px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-semibold text-[#334155] hover:bg-[#F8FAFC] inline-flex items-center justify-center gap-1.5"
                    @click="resetPrefs"
                >
                    <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Kembalikan ke Semula</span>
                </button>

                <div class="pt-3 border-t border-[#E2E8F0] space-y-2">
                    <p class="text-xs font-bold text-[#0F172A]">Bantuan Cepat</p>
                    <Link
                        href="/layanan-surat"
                        class="min-h-[42px] px-3.5 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#2563EB] flex items-center gap-2.5 text-sm font-medium text-[#0F172A]"
                        @click="open = false"
                    >
                        <FileCheck2 class="w-4 h-4 text-[#173B70] shrink-0" aria-hidden="true" />
                        <span>Ajukan Surat Online</span>
                    </Link>
                    <Link
                        href="/lacak"
                        class="min-h-[42px] px-3.5 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#2563EB] flex items-center gap-2.5 text-sm font-medium text-[#0F172A]"
                        @click="open = false"
                    >
                        <Search class="w-4 h-4 text-[#173B70] shrink-0" aria-hidden="true" />
                        <span>Lacak Nomor Tiket</span>
                    </Link>
                    <a
                        v-if="whatsappLink"
                        :href="whatsappLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[42px] px-3.5 rounded-lg bg-[#15803D] text-white hover:bg-[#166534] flex items-center gap-2.5 text-sm font-semibold"
                    >
                        <MessageCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Chat WhatsApp Kantor</span>
                    </a>
                </div>
            </div>
        </div>

        <button
            type="button"
            class="min-w-[56px] min-h-[56px] rounded-full bg-[#173B70] text-white shadow-xl hover:bg-[#0F2A52] active:scale-95 transition-all inline-flex items-center justify-center border-2 border-white"
            :aria-expanded="open"
            :aria-label="open ? 'Tutup menu aksesibilitas dan bantuan' : 'Buka menu aksesibilitas dan bantuan'"
            @click.stop="open = !open"
        >
            <X v-if="open" class="w-6 h-6" aria-hidden="true" />
            <Accessibility v-else class="w-6 h-6" aria-hidden="true" />
        </button>
    </div>
</template>
