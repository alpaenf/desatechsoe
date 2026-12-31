<script setup lang="ts">
import { computed, ref, nextTick, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Menu, X, ChevronDown, MapPin, Phone, Mail, Clock } from 'lucide-vue-next';
import AccessibilityWidget from '@/Components/AccessibilityWidget.vue';
import type { SharedProps } from '@/types';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage<SharedProps>();
const tenant = computed(() => page.props.tenant);
const menuPages = computed(() => page.props.menuPages ?? []);
const user = computed(() => page.props.auth.user);

const mobileOpen = ref(false);
const openMobileGroup = ref<string | null>(null);
const scrolled = ref(false);
const openDropdown = ref<string | null>(null);
const menuBtnRef = ref<HTMLButtonElement | null>(null);
const navRef = ref<HTMLElement | null>(null);

interface DropdownChild {
    label: string;
    href: string;
    description?: string;
}

const profilChildren = computed<DropdownChild[]>(() => [
    { label: 'Profil & Sejarah', href: '/profil', description: 'Visi, misi, geografis, dan wilayah dusun.' },
    { label: 'Pemerintahan', href: '/pemerintahan', description: 'Perangkat desa dan lembaga kemasyarakatan.' },
    ...menuPages.value.map((p) => ({
        label: p.title,
        href: `/halaman/${p.slug}`,
    })),
]);

const infoChildren: DropdownChild[] = [
    { label: 'Berita Desa', href: '/berita', description: 'Artikel dan kabar terbaru desa.' },
    { label: 'Pengumuman', href: '/pengumuman', description: 'Pemberitahuan resmi dan jadwal layanan.' },
    { label: 'Agenda Kegiatan', href: '/agenda', description: 'Kalender kegiatan pemerintah desa.' },
    { label: 'Galeri', href: '/galeri', description: 'Album foto dan video dokumentasi.' },
];

const transChildren: DropdownChild[] = [
    { label: 'APBDes & Keuangan', href: '/transparansi', description: 'Anggaran, realisasi, dan dokumen publik.' },
    { label: 'PPID Desa', href: '/ppid', description: 'Daftar informasi publik dan permohonan.' },
    { label: 'JDIH Desa', href: '/jdih', description: 'Peraturan desa, Perkades, dan SK.' },
];

const potensiChildren: DropdownChild[] = [
    { label: 'Peta Digital', href: '/peta', description: 'Peta fasilitas, pembangunan, UMKM, dan wisata.' },
    { label: 'Pembangunan Desa', href: '/pembangunan', description: 'Perencanaan dan progres kegiatan fisik.' },
    { label: 'UMKM & BUMDes', href: '/ekonomi', description: 'Direktori usaha warga dan unit BUMDes.' },
    { label: 'Wisata & Potensi', href: '/wisata', description: 'Destinasi lokal, tiket, dan fasilitas.' },
    { label: 'Harga Komoditas', href: '/komoditas', description: 'Pantauan harga komoditas pertanian dan pangan.' },
    { label: 'Lowongan & Pelatihan', href: '/lowongan', description: 'Info kerja dan pelatihan keterampilan warga.' },
    { label: 'Program Sosial & CSR', href: '/program-sosial', description: 'Informasi program bantuan tanpa data pribadi.' },
];

const serviceChildren: DropdownChild[] = [
    { label: 'Layanan Surat Online', href: '/layanan-surat', description: 'Ajukan surat keterangan dan pengantar.' },
    { label: 'Lacak Semua Tiket', href: '/lacak', description: 'Cek status surat, pengaduan, PPID, atau reservasi.' },
    { label: 'Jadwal Posyandu & Kesehatan', href: '/kesehatan', description: 'Informasi jadwal kegiatan kesehatan desa.' },
    { label: 'Perpustakaan Digital', href: '/perpustakaan', description: 'Katalog buku dan koleksi bacaan publik.' },
    { label: 'Pengaduan & Aspirasi', href: '/pengaduan', description: 'Sampaikan laporan atau usulan warga.' },
    { label: 'Survei Kepuasan', href: '/survei', description: 'Nilai kualitas layanan kantor desa.' },
    { label: 'Buku Tamu Digital', href: '/buku-tamu', description: 'Catat kunjungan ke kantor desa.' },
];

function isActive(href: string): boolean {
    const current = page.url.split('?')[0];
    if (href === '/') return current === '/';
    return current === href || current.startsWith(`${href}/`);
}

const isProfilActive = computed(() => profilChildren.value.some((c) => isActive(c.href)));
const isInfoActive = computed(() => infoChildren.some((c) => isActive(c.href)));
const isTransActive = computed(() => transChildren.some((c) => isActive(c.href)));
const isPotensiActive = computed(() => potensiChildren.some((c) => isActive(c.href)));
const isServiceActive = computed(() => serviceChildren.some((c) => isActive(c.href)));

const mobileGroups = computed(() => [
    { key: 'profil', label: 'Profil Desa', active: isProfilActive.value, items: profilChildren.value },
    { key: 'informasi', label: 'Informasi', active: isInfoActive.value, items: infoChildren },
    { key: 'transparansi', label: 'Transparansi', active: isTransActive.value, items: transChildren },
    { key: 'potensi', label: 'Potensi & Smart Village', active: isPotensiActive.value, items: potensiChildren },
    { key: 'layanan', label: 'Layanan Publik', active: isServiceActive.value, items: serviceChildren },
]);

function toggleMobileMenu() {
    mobileOpen.value = !mobileOpen.value;
    if (mobileOpen.value) {
        const activeGroup = mobileGroups.value.find((g) => g.active);
        openMobileGroup.value = activeGroup?.key ?? null;
    }
}

function toggleMobileGroup(key: string) {
    openMobileGroup.value = openMobileGroup.value === key ? null : key;
}

function toggleDropdown(name: string) {
    openDropdown.value = openDropdown.value === name ? null : name;
}

function closeAll() {
    openDropdown.value = null;
    if (mobileOpen.value) {
        mobileOpen.value = false;
        nextTick(() => menuBtnRef.value?.focus());
    }
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        if (openDropdown.value) {
            openDropdown.value = null;
        } else if (mobileOpen.value) {
            closeAll();
        }
    }
}

function handleClickOutside(event: MouseEvent) {
    if (navRef.value && !navRef.value.contains(event.target as Node)) {
        openDropdown.value = null;
    }
}

function handleScroll() {
    scrolled.value = window.scrollY > 24;
}

watch(
    () => page.url,
    () => {
        openDropdown.value = null;
        mobileOpen.value = false;
    }
);

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
    document.addEventListener('keydown', handleKeydown);
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    document.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <Head>
        <title>{{ title || tenant?.website_title || tenant?.name || 'DesaOne' }}</title>
        <meta
            v-if="description || tenant?.meta_description"
            name="description"
            :content="description || tenant?.meta_description || ''"
        />
        <meta property="og:title" :content="title || tenant?.website_title || tenant?.name || 'DesaOne'" />
        <meta
            v-if="description || tenant?.meta_description"
            property="og:description"
            :content="description || tenant?.meta_description || ''"
        />
        <meta v-if="tenant?.banner_url || tenant?.logo_url" property="og:image" :content="tenant?.banner_url || tenant?.logo_url || ''" />
    </Head>

    <div class="min-h-screen flex flex-col bg-[#F8FAFC] text-[#0F172A]">
        <a href="#main-content" class="desa-skip-link">Loncat ke konten utama</a>

        <header class="sticky top-0 z-40 h-16 w-full pointer-events-none">
            <div
                class="desa-nav-shell pointer-events-auto mx-auto"
                :class="{ 'is-scrolled': scrolled, 'is-open': mobileOpen }"
            >
                <div
                    class="max-w-7xl mx-auto transition-[padding] duration-300"
                    :class="scrolled ? 'px-5 sm:px-6' : 'px-4 sm:px-6 lg:px-8'"
                >
                    <div
                        class="flex items-center justify-between gap-4 transition-[height] duration-300"
                        :class="scrolled ? 'h-14' : 'h-16'"
                    >
                        <Link href="/" class="min-w-0 leading-tight">
                            <p
                                class="text-base sm:text-lg font-bold tracking-tight truncate text-[#0F172A] transition-colors duration-300"
                            >
                                {{ tenant?.name ?? 'DesaOne' }}
                            </p>
                            <p
                                v-if="tenant"
                                class="desa-nav-subtitle text-xs truncate text-[#475569] transition-all duration-300"
                                :class="{ 'is-hidden': scrolled }"
                            >
                                Kec. {{ tenant.district }}, {{ tenant.regency }}
                            </p>
                        </Link>

                        <nav ref="navRef" aria-label="Navigasi utama" class="hidden md:flex items-center gap-1">
                            <Link
                                href="/"
                                class="min-h-[38px] px-3.5 inline-flex items-center text-sm transition-colors duration-200 whitespace-nowrap"
                                :class="[
                                    isActive('/')
                                        ? 'font-bold text-[#173B70]'
                                        : 'font-medium text-[#475569] hover:text-[#0F172A]',
                                ]"
                                :aria-current="isActive('/') ? 'page' : undefined"
                            >
                                Beranda
                            </Link>

                            <div class="relative">
                                <button
                                    type="button"
                                    class="min-h-[38px] px-3.5 inline-flex items-center gap-1 text-sm transition-colors duration-200 whitespace-nowrap"
                                    :class="[
                                        isProfilActive ? 'font-bold' : 'font-medium',
                                        isProfilActive || openDropdown === 'profil'
                                            ? 'text-[#173B70]'
                                            : 'text-[#475569] hover:text-[#0F172A]',
                                    ]"
                                    :aria-expanded="openDropdown === 'profil'"
                                    aria-haspopup="menu"
                                    @click.stop="toggleDropdown('profil')"
                                >
                                    <span>Profil</span>
                                    <ChevronDown
                                        class="w-4 h-4 transition-transform duration-200"
                                        :class="openDropdown === 'profil' ? 'rotate-180' : ''"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-if="openDropdown === 'profil'"
                                    role="menu"
                                    class="absolute left-0 mt-2.5 w-72 rounded-xl bg-white border border-[#E2E8F0] shadow-xl py-2 text-[#0F172A] z-50"
                                >
                                    <Link
                                        v-for="child in profilChildren"
                                        :key="child.href"
                                        :href="child.href"
                                        role="menuitem"
                                        class="block px-4 py-2.5 hover:bg-[#F8FAFC] transition-colors"
                                        @click="openDropdown = null"
                                    >
                                        <p
                                            class="text-sm"
                                            :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'"
                                        >
                                            {{ child.label }}
                                        </p>
                                        <p v-if="child.description" class="text-xs text-[#475569] mt-0.5">
                                            {{ child.description }}
                                        </p>
                                    </Link>
                                </div>
                            </div>

                            <div class="relative">
                                <button
                                    type="button"
                                    class="min-h-[38px] px-3.5 inline-flex items-center gap-1 text-sm transition-colors duration-200 whitespace-nowrap"
                                    :class="[
                                        isInfoActive ? 'font-bold' : 'font-medium',
                                        isInfoActive || openDropdown === 'informasi'
                                            ? 'text-[#173B70]'
                                            : 'text-[#475569] hover:text-[#0F172A]',
                                    ]"
                                    :aria-expanded="openDropdown === 'informasi'"
                                    aria-haspopup="menu"
                                    @click.stop="toggleDropdown('informasi')"
                                >
                                    <span>Informasi</span>
                                    <ChevronDown
                                        class="w-4 h-4 transition-transform duration-200"
                                        :class="openDropdown === 'informasi' ? 'rotate-180' : ''"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-if="openDropdown === 'informasi'"
                                    role="menu"
                                    class="absolute left-0 mt-2.5 w-72 rounded-xl bg-white border border-[#E2E8F0] shadow-xl py-2 text-[#0F172A] z-50"
                                >
                                    <Link
                                        v-for="child in infoChildren"
                                        :key="child.href"
                                        :href="child.href"
                                        role="menuitem"
                                        class="block px-4 py-2.5 hover:bg-[#F8FAFC] transition-colors"
                                        @click="openDropdown = null"
                                    >
                                        <p
                                            class="text-sm"
                                            :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'"
                                        >
                                            {{ child.label }}
                                        </p>
                                        <p v-if="child.description" class="text-xs text-[#475569] mt-0.5">
                                            {{ child.description }}
                                        </p>
                                    </Link>
                                </div>
                            </div>

                            <div class="relative">
                                <button
                                    type="button"
                                    class="min-h-[38px] px-3.5 inline-flex items-center gap-1 text-sm transition-colors duration-200 whitespace-nowrap"
                                    :class="[
                                        isTransActive ? 'font-bold' : 'font-medium',
                                        isTransActive || openDropdown === 'transparansi'
                                            ? 'text-[#173B70]'
                                            : 'text-[#475569] hover:text-[#0F172A]',
                                    ]"
                                    :aria-expanded="openDropdown === 'transparansi'"
                                    aria-haspopup="menu"
                                    @click.stop="toggleDropdown('transparansi')"
                                >
                                    <span>Transparansi</span>
                                    <ChevronDown
                                        class="w-4 h-4 transition-transform duration-200"
                                        :class="openDropdown === 'transparansi' ? 'rotate-180' : ''"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-if="openDropdown === 'transparansi'"
                                    role="menu"
                                    class="absolute left-0 mt-2.5 w-72 rounded-xl bg-white border border-[#E2E8F0] shadow-xl py-2 text-[#0F172A] z-50"
                                >
                                    <Link
                                        v-for="child in transChildren"
                                        :key="child.href"
                                        :href="child.href"
                                        role="menuitem"
                                        class="block px-4 py-2.5 hover:bg-[#F8FAFC] transition-colors"
                                        @click="openDropdown = null"
                                    >
                                        <p class="text-sm" :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'">
                                            {{ child.label }}
                                        </p>
                                        <p v-if="child.description" class="text-xs text-[#475569] mt-0.5">{{ child.description }}</p>
                                    </Link>
                                </div>
                            </div>

                            <div class="relative">
                                <button
                                    type="button"
                                    class="min-h-[38px] px-3.5 inline-flex items-center gap-1 text-sm transition-colors duration-200 whitespace-nowrap"
                                    :class="[
                                        isPotensiActive ? 'font-bold' : 'font-medium',
                                        isPotensiActive || openDropdown === 'potensi'
                                            ? 'text-[#173B70]'
                                            : 'text-[#475569] hover:text-[#0F172A]',
                                    ]"
                                    :aria-expanded="openDropdown === 'potensi'"
                                    aria-haspopup="menu"
                                    @click.stop="toggleDropdown('potensi')"
                                >
                                    <span>Potensi</span>
                                    <ChevronDown
                                        class="w-4 h-4 transition-transform duration-200"
                                        :class="openDropdown === 'potensi' ? 'rotate-180' : ''"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-if="openDropdown === 'potensi'"
                                    role="menu"
                                    class="absolute right-0 mt-2.5 w-80 rounded-xl bg-white border border-[#E2E8F0] shadow-xl py-2 text-[#0F172A] z-50"
                                >
                                    <Link
                                        v-for="child in potensiChildren"
                                        :key="child.href"
                                        :href="child.href"
                                        role="menuitem"
                                        class="block px-4 py-2 hover:bg-[#F8FAFC] transition-colors"
                                        @click="openDropdown = null"
                                    >
                                        <p class="text-sm" :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'">
                                            {{ child.label }}
                                        </p>
                                        <p v-if="child.description" class="text-xs text-[#475569] mt-0.5">{{ child.description }}</p>
                                    </Link>
                                </div>
                            </div>

                            <div class="relative">
                                <button
                                    type="button"
                                    class="min-h-[38px] px-3.5 inline-flex items-center gap-1 text-sm transition-colors duration-200 whitespace-nowrap"
                                    :class="[
                                        isServiceActive ? 'font-bold' : 'font-medium',
                                        isServiceActive || openDropdown === 'layanan'
                                            ? 'text-[#173B70]'
                                            : 'text-[#475569] hover:text-[#0F172A]',
                                    ]"
                                    :aria-expanded="openDropdown === 'layanan'"
                                    aria-haspopup="menu"
                                    @click.stop="toggleDropdown('layanan')"
                                >
                                    <span>Layanan</span>
                                    <ChevronDown
                                        class="w-4 h-4 transition-transform duration-200"
                                        :class="openDropdown === 'layanan' ? 'rotate-180' : ''"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div
                                    v-if="openDropdown === 'layanan'"
                                    role="menu"
                                    class="absolute right-0 mt-2.5 w-72 rounded-xl bg-white border border-[#E2E8F0] shadow-xl py-2 text-[#0F172A] z-50"
                                >
                                    <Link
                                        v-for="child in serviceChildren"
                                        :key="child.href"
                                        :href="child.href"
                                        role="menuitem"
                                        class="block px-4 py-2.5 hover:bg-[#F8FAFC] transition-colors"
                                        @click="openDropdown = null"
                                    >
                                        <p class="text-sm" :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'">
                                            {{ child.label }}
                                        </p>
                                        <p v-if="child.description" class="text-xs text-[#475569] mt-0.5">{{ child.description }}</p>
                                    </Link>
                                </div>
                            </div>
                        </nav>

                        <div class="flex items-center gap-2 shrink-0">
                            <Link
                                :href="user ? '/admin' : '/login'"
                                class="hidden sm:inline-flex min-h-[38px] px-4 items-center justify-center text-sm font-semibold bg-[#173B70] text-white hover:bg-[#0F2A52] transition-all duration-300 whitespace-nowrap"
                                :class="scrolled ? 'rounded-full' : 'rounded-lg'"
                            >
                                {{ user ? 'Dashboard Admin' : 'Masuk Petugas' }}
                            </Link>

                            <button
                                ref="menuBtnRef"
                                type="button"
                                class="md:hidden min-w-[44px] min-h-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-[#0F172A] hover:text-[#173B70] transition-colors"
                                :aria-expanded="mobileOpen"
                                :aria-label="mobileOpen ? 'Tutup menu' : 'Buka menu'"
                                aria-controls="mobile-public-nav"
                                @click="toggleMobileMenu"
                            >
                                <X v-if="mobileOpen" class="w-6 h-6" aria-hidden="true" />
                                <Menu v-else class="w-6 h-6" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="mobileOpen"
                    id="mobile-public-nav"
                    class="md:hidden border-t bg-white border-[#E2E8F0] max-h-[calc(100vh-5rem)] overflow-y-auto transition-colors duration-300"
                    :class="scrolled ? 'rounded-b-[20px]' : ''"
                >
                    <nav aria-label="Navigasi seluler" class="px-4 py-3 divide-y divide-[#E2E8F0]">
                        <Link
                            href="/"
                            class="min-h-[46px] px-2 flex items-center text-sm"
                            :class="isActive('/') ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'"
                            @click="mobileOpen = false"
                        >
                            Beranda
                        </Link>

                        <div v-for="group in mobileGroups" :key="group.key">
                            <button
                                type="button"
                                class="w-full min-h-[46px] px-2 flex items-center justify-between gap-2 text-sm text-left"
                                :class="group.active || openMobileGroup === group.key ? 'font-bold text-[#173B70]' : 'font-medium text-[#0F172A]'"
                                :aria-expanded="openMobileGroup === group.key"
                                @click="toggleMobileGroup(group.key)"
                            >
                                <span>{{ group.label }}</span>
                                <ChevronDown
                                    class="w-4 h-4 text-[#64748B] shrink-0 transition-transform duration-200"
                                    :class="openMobileGroup === group.key ? 'rotate-180 text-[#173B70]' : ''"
                                    aria-hidden="true"
                                />
                            </button>

                            <div v-if="openMobileGroup === group.key" class="pb-2 pl-4 space-y-0.5">
                                <Link
                                    v-for="child in group.items"
                                    :key="child.href"
                                    :href="child.href"
                                    class="min-h-[42px] px-2 flex items-center text-sm rounded-lg"
                                    :class="isActive(child.href) ? 'font-bold text-[#173B70]' : 'font-medium text-[#475569] hover:text-[#0F172A]'"
                                    @click="mobileOpen = false"
                                >
                                    {{ child.label }}
                                </Link>
                            </div>
                        </div>

                        <div class="pt-4 pb-2">
                            <Link
                                :href="user ? '/admin' : '/login'"
                                class="min-h-[44px] w-full inline-flex items-center justify-center rounded-lg text-sm font-semibold bg-[#173B70] text-white hover:bg-[#0F2A52]"
                                @click="mobileOpen = false"
                            >
                                {{ user ? 'Dashboard Admin' : 'Masuk Petugas' }}
                            </Link>
                        </div>
                    </nav>
                </div>
            </div>
        </header>

        <main id="main-content" class="relative flex-1 overflow-x-clip">
            <div class="desa-batik-edges" aria-hidden="true" />
            <div class="relative">
                <slot />
            </div>
        </main>

        <footer class="relative bg-[#173B70] text-white mt-16 overflow-hidden">
            <div class="desa-batik-layer desa-batik-dark" aria-hidden="true" />
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                    <div class="md:col-span-5 space-y-4">
                        <div>
                            <p class="text-lg font-bold tracking-tight text-white">{{ tenant?.name ?? 'DesaOne' }}</p>
                            <p v-if="tenant" class="text-sm text-[#CBD5E1] mt-0.5">
                                Kecamatan {{ tenant.district }}, {{ tenant.regency }}, {{ tenant.province }}
                            </p>
                        </div>
                        <p class="text-sm text-[#E2E8F0] leading-relaxed max-w-md">
                            {{ tenant?.tagline ?? 'Satu Platform, Untuk Kemajuan Desa.' }}
                        </p>
                        <div class="space-y-2 text-sm text-[#E2E8F0]">
                            <p v-if="tenant?.address" class="flex items-start gap-2.5">
                                <MapPin class="w-4 h-4 shrink-0 mt-0.5 text-[#93C5FD]" aria-hidden="true" />
                                <span>{{ tenant.address }}</span>
                            </p>
                            <p v-if="tenant?.service_hours" class="flex items-start gap-2.5">
                                <Clock class="w-4 h-4 shrink-0 mt-0.5 text-[#93C5FD]" aria-hidden="true" />
                                <span>Jam layanan: {{ tenant.service_hours }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="md:col-span-3 space-y-3">
                        <h2 class="text-sm font-semibold text-white">Jelajahi</h2>
                        <ul class="space-y-2 text-sm">
                            <li><Link href="/profil" class="text-[#CBD5E1] hover:text-white hover:underline">Profil Desa</Link></li>
                            <li><Link href="/pemerintahan" class="text-[#CBD5E1] hover:text-white hover:underline">Pemerintahan</Link></li>
                            <li><Link href="/layanan-surat" class="text-[#CBD5E1] hover:text-white hover:underline">Layanan Surat</Link></li>
                            <li><Link href="/layanan-surat/lacak" class="text-[#CBD5E1] hover:text-white hover:underline">Lacak Tiket Surat</Link></li>
                            <li><Link href="/berita" class="text-[#CBD5E1] hover:text-white hover:underline">Berita Desa</Link></li>
                            <li><Link href="/pengumuman" class="text-[#CBD5E1] hover:text-white hover:underline">Pengumuman</Link></li>
                            <li><Link href="/agenda" class="text-[#CBD5E1] hover:text-white hover:underline">Agenda Kegiatan</Link></li>
                            <li><Link href="/galeri" class="text-[#CBD5E1] hover:text-white hover:underline">Galeri</Link></li>
                        </ul>
                    </div>

                    <div class="md:col-span-4 space-y-3">
                        <h2 class="text-sm font-semibold text-white">Kontak Kantor Desa</h2>
                        <ul class="space-y-2.5 text-sm text-[#E2E8F0]">
                            <li v-if="tenant?.phone" class="flex items-center gap-2.5">
                                <Phone class="w-4 h-4 shrink-0 text-[#93C5FD]" aria-hidden="true" />
                                <a :href="`tel:${tenant.phone}`" class="hover:underline">{{ tenant.phone }}</a>
                            </li>
                            <li v-if="tenant?.email" class="flex items-center gap-2.5 min-w-0">
                                <Mail class="w-4 h-4 shrink-0 text-[#93C5FD]" aria-hidden="true" />
                                <a :href="`mailto:${tenant.email}`" class="hover:underline break-all">{{ tenant.email }}</a>
                            </li>
                            <li v-if="!tenant?.phone && !tenant?.email" class="text-[#CBD5E1]">
                                Kontak resmi dapat dilengkapi melalui pengaturan desa.
                            </li>
                        </ul>
                        <div class="pt-3 flex flex-wrap gap-3 text-sm">
                            <a v-if="tenant?.instagram_url" :href="tenant.instagram_url" target="_blank" rel="noopener noreferrer" class="text-[#CBD5E1] hover:text-white underline">Instagram</a>
                            <a v-if="tenant?.facebook_url" :href="tenant.facebook_url" target="_blank" rel="noopener noreferrer" class="text-[#CBD5E1] hover:text-white underline">Facebook</a>
                            <a v-if="tenant?.youtube_url" :href="tenant.youtube_url" target="_blank" rel="noopener noreferrer" class="text-[#CBD5E1] hover:text-white underline">YouTube</a>
                        </div>
                    </div>
                </div>

                <div class="mt-10 pt-6 border-t border-white/15 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-[#CBD5E1]">
                    <p>&copy; {{ new Date().getFullYear() }} {{ tenant?.name ?? 'DesaOne' }}. Dikelola melalui platform DesaOne.</p>
                    <p>
                        Made by
                        <a
                            href="https://techsoe.com"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-semibold text-white no-underline hover:text-[#BFDBFE] transition-colors"
                        >techsoe.com</a>
                    </p>
                </div>
            </div>
        </footer>

        <AccessibilityWidget />
    </div>
</template>

<style scoped>
.desa-nav-shell {
    width: 100%;
    max-width: 1920px;
    transform: translateY(0);
    border-radius: 0px;
    background-color: #ffffff;
    border: 1px solid transparent;
    box-shadow: 0 0 0 rgba(15, 23, 42, 0);
    transition:
        max-width 420ms cubic-bezier(0.22, 1, 0.36, 1),
        width 420ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 420ms cubic-bezier(0.22, 1, 0.36, 1),
        border-radius 420ms cubic-bezier(0.22, 1, 0.36, 1),
        background-color 320ms ease,
        border-color 320ms ease,
        box-shadow 360ms ease;
    will-change: max-width, width, transform, border-radius;
}

.desa-nav-shell.is-scrolled {
    width: calc(100% - 1.5rem);
    max-width: 1120px;
    transform: translateY(10px);
    border-radius: 28px;
    background-color: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(12px);
    border-color: #e2e8f0;
    box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.16);
}

.desa-nav-shell.is-scrolled.is-open {
    border-radius: 20px;
}

.desa-nav-subtitle {
    max-height: 20px;
    opacity: 1;
    overflow: hidden;
    transition:
        max-height 280ms cubic-bezier(0.22, 1, 0.36, 1),
        opacity 200ms ease;
}

.desa-nav-subtitle.is-hidden {
    max-height: 0;
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .desa-nav-shell,
    .desa-nav-subtitle {
        transition: none;
    }
}
</style>
