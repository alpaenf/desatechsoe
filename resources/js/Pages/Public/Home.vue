<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    Pin,
    FileCheck2,
    Search,
    MessageSquareWarning,
    Wallet,
    FolderOpen,
    Scale,
    MapPin,
    HardHat,
    Store,
    Mountain,
    HeartPulse,
    Library,
    TrendingUp,
    Briefcase,
    HeartHandshake,
    Star,
    BookOpen,
    Clock,
    Mail,
} from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import HeroSlider, { type HeroSlide } from '@/Components/HeroSlider.vue';
import NewsThumbnail from '@/Components/NewsThumbnail.vue';
import desaPanoramaCartoon from '../../../images/desa-panorama-cartoon.svg';
import {
    announcementCategoryLabel,
    eventStatusLabel,
    formatDate,
    formatTime,
    galleryCategoryLabel,
} from '@/utils/format';
import type { Announcement, Gallery, Official, Post, VillageEvent } from '@/types';

const props = defineProps<{
    village: {
        id: number;
        name: string;
        slug: string;
        code: string | null;
        district: string;
        regency: string;
        province: string;
        tagline: string | null;
        address: string | null;
        phone: string | null;
        whatsapp_number: string | null;
        email: string | null;
        service_hours: string | null;
        welcome_title: string | null;
        welcome_message: string | null;
        village_head_name: string | null;
        village_head_photo_url: string | null;
        banner_url: string | null;
        website_title: string | null;
        meta_description: string | null;
    };
    featuredPost: Post | null;
    latestPosts: Post[];
    announcements: Announcement[];
    upcomingEvents: VillageEvent[];
    officials: Official[];
    galleries: Gallery[];
    stats: {
        dusuns: number;
        rws: number;
        rts: number;
        officials: number;
        institutions: number;
        posts: number;
    };
    financeSummary: {
        year: number;
        data_source: string;
        is_verified: boolean;
        pendapatan_budget: number;
        pendapatan_realization: number;
        belanja_budget: number;
        belanja_realization: number;
    } | null;
    recentProjects: Array<{
        id: number;
        title: string;
        sector: string;
        fiscal_year: number;
        progress_percent: number;
        status: string;
        budget_amount: string | number;
    }>;
    umkms: Array<{
        id: number;
        name: string;
        category: string;
        featured_products: string | null;
        photo_url: string | null;
        is_verified: boolean;
    }>;
    tourism: Array<{
        id: number;
        name: string;
        category: string;
        location: string | null;
        ticket_price: string | null;
        photo_url: string | null;
    }>;
    posyanduActivities: Array<{
        id: number;
        title: string;
        activity_date: string;
        activity_time: string | null;
        location: string | null;
    }>;
    portalCounts: {
        open_jobs: number;
        library_books: number;
        social_programs: number;
        legal_docs: number;
    };
}>();

const quickLinks = [
    { label: 'Layanan Surat', desc: 'Ajukan online', href: '/layanan-surat', icon: FileCheck2 },
    { label: 'Lacak Tiket', desc: 'Surat, aduan, PPID', href: '/lacak', icon: Search },
    { label: 'Pengaduan', desc: 'Laporan & aspirasi', href: '/pengaduan', icon: MessageSquareWarning },
    { label: 'APBDes', desc: 'Anggaran desa', href: '/transparansi', icon: Wallet },
    { label: 'PPID', desc: 'Informasi publik', href: '/ppid', icon: FolderOpen },
    { label: 'JDIH', desc: 'Perdes & SK', href: '/jdih', icon: Scale },
    { label: 'Peta Desa', desc: 'Lokasi & wilayah', href: '/peta', icon: MapPin },
    { label: 'Pembangunan', desc: 'Progres proyek', href: '/pembangunan', icon: HardHat },
    { label: 'UMKM', desc: 'Usaha warga & BUMDes', href: '/ekonomi', icon: Store },
    { label: 'Wisata', desc: 'Potensi & tiket', href: '/wisata', icon: Mountain },
    { label: 'Posyandu', desc: 'Jadwal kesehatan', href: '/kesehatan', icon: HeartPulse },
    { label: 'Perpustakaan', desc: 'Katalog bacaan', href: '/perpustakaan', icon: Library },
];

const moreQuickLinks = computed(() => [
    { label: 'Komoditas', fullLabel: 'Harga Komoditas', href: '/komoditas', icon: TrendingUp },
    {
        label: props.portalCounts.open_jobs > 0 ? `Lowongan (${props.portalCounts.open_jobs})` : 'Lowongan',
        fullLabel: props.portalCounts.open_jobs > 0 ? `Lowongan & Pelatihan (${props.portalCounts.open_jobs})` : 'Lowongan & Pelatihan',
        href: '/lowongan',
        icon: Briefcase,
    },
    { label: 'Bansos & CSR', fullLabel: 'Program Sosial & CSR', href: '/program-sosial', icon: HeartHandshake },
    { label: 'Survei', fullLabel: 'Survei Kepuasan', href: '/survei', icon: Star },
    { label: 'Buku Tamu', fullLabel: 'Buku Tamu Digital', href: '/buku-tamu', icon: BookOpen },
]);

const galleriesWithCovers = computed(() => props.galleries.filter((g) => Boolean(g.cover_url)));

const heroSlides = computed<HeroSlide[]>(() => {
    const slides: HeroSlide[] = [];
    const usedImages = new Set<string>();

    if (props.village.banner_url) usedImages.add(props.village.banner_url);
    slides.push({
        id: 'village-main',
        kicker: `Pemerintah Kecamatan ${props.village.district}, ${props.village.regency}`,
        title: props.village.name,
        subtitle: props.village.tagline || `Portal informasi resmi dan layanan digital masyarakat ${props.village.name}.`,
        imageUrl: props.village.banner_url || desaPanoramaCartoon,
        bgClass: 'bg-[#173B70]',
        primaryLabel: 'Ajukan Surat Online',
        primaryHref: '/layanan-surat',
        secondaryLabel: 'Sampaikan Pengaduan',
        secondaryHref: '/pengaduan',
    });

    const pushPhotoSlide = (slide: HeroSlide) => {
        if (!slide.imageUrl || usedImages.has(slide.imageUrl) || slides.length >= 5) return;
        usedImages.add(slide.imageUrl);
        slides.push(slide);
    };

    if (props.featuredPost?.thumbnail_url) {
        pushPhotoSlide({
            id: `post-featured-${props.featuredPost.id}`,
            kicker: props.featuredPost.category?.name || 'Berita Utama',
            title: props.featuredPost.title,
            subtitle: props.featuredPost.excerpt || 'Baca informasi terbaru dari pemerintah desa.',
            imageUrl: props.featuredPost.thumbnail_url,
            primaryLabel: 'Baca Berita',
            primaryHref: `/berita/${props.featuredPost.slug}`,
        });
    }

    for (const post of props.latestPosts) {
        if (!post.thumbnail_url) continue;
        pushPhotoSlide({
            id: `post-${post.id}`,
            kicker: post.category?.name || 'Berita Desa',
            title: post.title,
            subtitle: post.excerpt || 'Kabar dan kegiatan terbaru desa.',
            imageUrl: post.thumbnail_url,
            primaryLabel: 'Baca Berita',
            primaryHref: `/berita/${post.slug}`,
        });
    }

    for (const gallery of props.galleries) {
        if (!gallery.cover_url) continue;
        pushPhotoSlide({
            id: `gallery-${gallery.id}`,
            kicker: 'Galeri Kegiatan',
            title: gallery.title,
            subtitle: gallery.description || 'Dokumentasi kegiatan dan pembangunan desa.',
            imageUrl: gallery.cover_url,
            primaryLabel: 'Lihat Galeri',
            primaryHref: `/galeri/${gallery.slug}`,
        });
    }

    for (const dest of props.tourism) {
        if (!dest.photo_url) continue;
        pushPhotoSlide({
            id: `tourism-${dest.id}`,
            kicker: 'Wisata Desa',
            title: dest.name,
            subtitle: dest.location || `Kenali destinasi unggulan di ${props.village.name}.`,
            imageUrl: dest.photo_url,
            primaryLabel: 'Jelajahi Wisata',
            primaryHref: '/wisata',
        });
    }

    if (slides.length < 3) {
        slides.push({
            id: 'service-letters',
            kicker: 'Layanan Administrasi',
            title: 'Urus Surat Tanpa Antre Lama',
            subtitle: 'Ajukan permohonan surat keterangan online dari rumah, lalu pantau prosesnya memakai nomor tiket.',
            imageUrl: desaPanoramaCartoon,
            bgClass: 'bg-[#0F4C5C]',
            primaryLabel: 'Ajukan Surat',
            primaryHref: '/layanan-surat',
            secondaryLabel: 'Lacak Tiket',
            secondaryHref: '/lacak',
        });
    }

    if (slides.length < 3) {
        slides.push({
            id: 'service-transparency',
            kicker: 'Keterbukaan Publik',
            title: 'Transparansi Anggaran & Pembangunan',
            subtitle: 'Akses ringkasan APBDes, progres proyek desa, PPID, serta sampaikan aspirasi Anda secara terbuka.',
            imageUrl: desaPanoramaCartoon,
            bgClass: 'bg-[#1E293B]',
            primaryLabel: 'Lihat APBDes',
            primaryHref: '/transparansi',
            secondaryLabel: 'Pengaduan Warga',
            secondaryHref: '/pengaduan',
        });
    }

    return slides;
});

const whatsappLink = computed(() => {
    const clean = props.village.whatsapp_number?.replace(/\D/g, '') ?? '';
    return clean ? `https://wa.me/${clean}` : null;
});

function dayNumber(dateStr: string): string {
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return '';
    return String(d.getDate()).padStart(2, '0');
}

function monthShort(dateStr: string): string {
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return '';
    return new Intl.DateTimeFormat('id-ID', { month: 'short' }).format(d).toUpperCase();
}

function rupiah(val: number | string): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val || 0));
}

function pctNum(real: number, budget: number): number {
    if (budget <= 0) return 0;
    return Math.min(100, Math.max(0, Math.round((real / budget) * 100)));
}

function projectStatusLabel(status: string): string {
    return ({ planned: 'Direncanakan', ongoing: 'Berjalan', completed: 'Selesai', cancelled: 'Dibatalkan' } as Record<string, string>)[status] ?? status;
}

function projectStatusTone(status: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    if (status === 'completed') return 'success';
    if (status === 'ongoing') return 'info';
    if (status === 'cancelled') return 'danger';
    return 'warning';
}
</script>

<template>
    <PublicLayout :title="village.website_title || village.name" :description="village.meta_description || undefined">
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-2 sm:pt-8 sm:pb-4">
            <HeroSlider :slides="heroSlides" :interval-ms="4500">
                <template #footer>
                    <div class="hidden md:block bg-black/40 backdrop-blur-md border-t border-white/20 px-5 py-3.5 sm:px-8 lg:px-14 text-white">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-white/95">
                                <span v-if="village.service_hours" class="inline-flex items-center gap-1.5">
                                    <Clock class="w-3.5 h-3.5 text-white/80 shrink-0" aria-hidden="true" />
                                    <span>{{ village.service_hours }}</span>
                                </span>
                                <span v-if="village.address" class="inline-flex items-center gap-1.5 min-w-0">
                                    <MapPin class="w-3.5 h-3.5 text-white/80 shrink-0" aria-hidden="true" />
                                    <span class="break-words">{{ village.address }}</span>
                                </span>
                                <span v-if="village.email || village.phone" class="inline-flex items-center gap-1.5 min-w-0">
                                    <Mail class="w-3.5 h-3.5 text-white/80 shrink-0" aria-hidden="true" />
                                    <span class="break-all">{{ village.email || village.phone }}</span>
                                </span>
                            </div>

                            <dl class="grid grid-cols-3 sm:grid-cols-6 gap-x-4 gap-y-2 pt-2.5 border-t border-white/20 lg:pt-0 lg:border-t-0 lg:border-l lg:border-white/20 lg:pl-6 shrink-0">
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.dusuns }}</dd>
                                    <dt class="text-[11px] text-white/85">Dusun</dt>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.rws }}</dd>
                                    <dt class="text-[11px] text-white/85">RW</dt>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.rts }}</dd>
                                    <dt class="text-[11px] text-white/85">RT</dt>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.officials }}</dd>
                                    <dt class="text-[11px] text-white/85">Perangkat</dt>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.institutions }}</dd>
                                    <dt class="text-[11px] text-white/85">Lembaga</dt>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <dd class="text-sm font-bold text-white">{{ stats.posts }}</dd>
                                    <dt class="text-[11px] text-white/85">Berita</dt>
                                </div>
                            </dl>
                        </div>
                    </div>
                </template>
            </HeroSlider>
        </section>

        <section aria-labelledby="quick-access-heading" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2 pb-6 md:pt-8 md:pb-8">
            <div class="sr-only md:not-sr-only md:flex md:flex-row md:items-baseline md:justify-between md:gap-2 md:pb-4 md:border-b md:border-[#E2E8F0]">
                <h2 id="quick-access-heading" class="text-xl sm:text-2xl font-bold tracking-tight text-[#0F172A]">
                    Akses Cepat Warga
                </h2>
                <p class="text-sm text-[#475569]">Pilih layanan administrasi, transparansi, atau informasi desa.</p>
            </div>

            <div class="mt-2 md:mt-6 rounded-2xl bg-white/95 px-2.5 py-5 sm:px-6 sm:py-8">
                <div class="grid grid-cols-4 md:grid-cols-6 gap-x-1.5 gap-y-5 sm:gap-x-4 sm:gap-y-7">
                    <Link
                        v-for="item in quickLinks"
                        :key="item.href"
                        :href="item.href"
                        :title="`${item.label}: ${item.desc}`"
                        :aria-label="`${item.label}: ${item.desc}`"
                        class="desa-quick-item group min-h-[44px] min-w-0 px-0.5 flex flex-col items-center gap-2 text-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#2563EB] rounded-xl"
                    >
                        <span
                            class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#DBEAFE] text-[#173B70] inline-flex items-center justify-center shrink-0 transition-all duration-200 ease-out group-hover:-translate-y-0.5 group-hover:scale-105 group-hover:shadow-md group-hover:bg-[#173B70] group-hover:text-white group-active:scale-95 group-active:bg-[#0F2A52] group-active:text-white"
                        >
                            <component
                                :is="item.icon"
                                class="desa-quick-icon w-7 h-7 sm:w-8 sm:h-8 transition-transform duration-200 ease-out"
                                :stroke-width="1.7"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="text-[11px] sm:text-sm font-medium text-[#334155] group-hover:text-[#0F172A] leading-tight transition-colors">
                            {{ item.label }}
                        </span>
                    </Link>
                </div>

                <div class="mt-6 pt-5 border-t border-[#E2E8F0] grid grid-cols-2 sm:flex sm:flex-wrap sm:justify-center gap-2">
                    <Link
                        v-for="link in moreQuickLinks"
                        :key="link.href"
                        :href="link.href"
                        :title="link.fullLabel"
                        :aria-label="link.fullLabel"
                        class="min-h-[44px] w-full sm:w-auto px-3 sm:px-3.5 rounded-lg border border-[#E2E8F0] bg-white text-xs sm:text-sm font-medium text-[#334155] hover:border-[#2563EB] hover:text-[#173B70] inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap transition-colors last:col-span-2 sm:last:col-span-1"
                    >
                        <component :is="link.icon" class="w-4 h-4 text-[#64748B] shrink-0" aria-hidden="true" />
                        <span>{{ link.label }}</span>
                    </Link>
                </div>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
                <div class="lg:col-span-8 min-w-0 rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-6">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#0F172A]">Berita Desa</h2>
                        <Link href="/berita" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Semua berita
                        </Link>
                    </div>

                    <div v-if="featuredPost" class="mt-7">
                        <article class="pb-7 border-b border-[#E2E8F0]">
                            <Link :href="`/berita/${featuredPost.slug}`" class="block mb-5 rounded-xl overflow-hidden border border-[#E2E8F0]">
                                <NewsThumbnail
                                    :src="featuredPost.thumbnail_url"
                                    :alt="featuredPost.title"
                                    aspect-class="aspect-[16/9]"
                                />
                            </Link>
                            <p class="text-xs font-medium text-[#475569]">
                                <span v-if="featuredPost.category" class="text-[#1D4ED8] font-semibold">{{ featuredPost.category.name }}</span>
                                <span v-if="featuredPost.category" class="mx-1.5" aria-hidden="true">·</span>
                                <span>{{ formatDate(featuredPost.published_at) }}</span>
                            </p>
                            <h3 class="mt-2 text-2xl sm:text-3xl font-bold text-[#0F172A] leading-snug tracking-tight">
                                <Link :href="`/berita/${featuredPost.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                                    {{ featuredPost.title }}
                                </Link>
                            </h3>
                            <p v-if="featuredPost.excerpt" class="mt-3 text-base text-[#334155] leading-relaxed max-w-2xl">
                                {{ featuredPost.excerpt }}
                            </p>
                            <div class="mt-4">
                                <Link :href="`/berita/${featuredPost.slug}`" class="text-sm font-semibold text-[#1D4ED8] hover:underline">
                                    Baca selengkapnya
                                </Link>
                            </div>
                        </article>

                        <div v-if="latestPosts.length > 0" class="divide-y divide-[#E2E8F0]">
                            <article v-for="post in latestPosts" :key="post.id" class="py-5 flex gap-4 sm:gap-5 items-start">
                                <Link
                                    :href="`/berita/${post.slug}`"
                                    class="shrink-0 w-24 sm:w-36 rounded-lg overflow-hidden border border-[#E2E8F0]"
                                    :aria-label="`Baca berita ${post.title}`"
                                >
                                    <NewsThumbnail
                                        :src="post.thumbnail_url"
                                        :alt="post.title"
                                        aspect-class="aspect-[16/10]"
                                        compact
                                    />
                                </Link>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-[#475569]">
                                        <span v-if="post.category" class="text-[#1D4ED8] font-semibold">{{ post.category.name }}</span>
                                        <span v-if="post.category" class="mx-1.5" aria-hidden="true">·</span>
                                        <span>{{ formatDate(post.published_at) }}</span>
                                    </p>
                                    <h3 class="mt-1 text-base sm:text-lg font-bold text-[#0F172A] leading-snug">
                                        <Link :href="`/berita/${post.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                                            {{ post.title }}
                                        </Link>
                                    </h3>
                                    <p v-if="post.excerpt" class="mt-1 text-sm text-[#475569] line-clamp-2 leading-relaxed">
                                        {{ post.excerpt }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>

                    <div v-else class="mt-6">
                        <EmptyState
                            title="Belum ada berita terbit"
                            description="Berita desa akan muncul di halaman ini setelah dipublikasikan melalui dashboard admin."
                        />
                    </div>
                </div>

                <aside class="lg:col-span-4 min-w-0 rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-6 h-fit">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">Pengumuman</h2>
                        <Link href="/pengumuman" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Semua
                        </Link>
                    </div>

                    <div v-if="announcements.length > 0" class="divide-y divide-[#E2E8F0] mt-2">
                        <article v-for="item in announcements" :key="item.id" class="py-5">
                            <p class="flex flex-wrap items-center gap-2 text-xs font-medium">
                                <span :class="item.category === 'darurat' ? 'text-[#B91C1C]' : 'text-[#1D4ED8]'">
                                    {{ announcementCategoryLabel(item.category) }}
                                </span>
                                <span v-if="item.is_pinned" class="inline-flex items-center gap-1 text-[#B45309]">
                                    <Pin class="w-3 h-3" aria-hidden="true" />
                                    Disematkan
                                </span>
                                <span class="text-[#64748B]">{{ formatDate(item.published_at) }}</span>
                            </p>
                            <h3 class="mt-1.5 text-base font-bold text-[#0F172A] leading-snug">
                                <Link :href="`/pengumuman/${item.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                                    {{ item.title }}
                                </Link>
                            </h3>
                            <p class="mt-1.5 text-sm text-[#475569] line-clamp-2 leading-relaxed">
                                {{ item.content }}
                            </p>
                        </article>
                    </div>
                    <p v-else class="mt-6 text-sm text-[#475569]">
                        Belum ada pengumuman aktif saat ini.
                    </p>
                </aside>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
            <div class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
                <div class="lg:col-span-6 min-w-0">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">Transparansi APBDes</h2>
                        <Link href="/transparansi" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Lihat rincian
                        </Link>
                    </div>

                    <div v-if="financeSummary" class="mt-6 space-y-5">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#475569]">
                            <StatusBadge :label="`Tahun ${financeSummary.year}`" tone="info" />
                            <StatusBadge :label="financeSummary.is_verified ? 'Terverifikasi' : 'Belum Diverifikasi'" :tone="financeSummary.is_verified ? 'success' : 'warning'" />
                        </div>

                        <div class="space-y-4">
                            <div>
                                <div class="flex flex-wrap justify-between gap-2 text-sm mb-1.5">
                                    <span class="font-medium text-[#0F172A]">Realisasi Pendapatan</span>
                                    <span class="font-semibold text-[#15803D]">
                                        {{ rupiah(financeSummary.pendapatan_realization) }}
                                        <span class="text-xs font-normal text-[#64748B]">({{ pctNum(financeSummary.pendapatan_realization, financeSummary.pendapatan_budget) }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-[#E2E8F0] overflow-hidden">
                                    <div class="h-full bg-[#15803D] rounded-full" :style="{ width: `${pctNum(financeSummary.pendapatan_realization, financeSummary.pendapatan_budget)}%` }" />
                                </div>
                                <p class="mt-1 text-xs text-[#64748B]">dari anggaran {{ rupiah(financeSummary.pendapatan_budget) }}</p>
                            </div>

                            <div>
                                <div class="flex flex-wrap justify-between gap-2 text-sm mb-1.5">
                                    <span class="font-medium text-[#0F172A]">Realisasi Belanja</span>
                                    <span class="font-semibold text-[#173B70]">
                                        {{ rupiah(financeSummary.belanja_realization) }}
                                        <span class="text-xs font-normal text-[#64748B]">({{ pctNum(financeSummary.belanja_realization, financeSummary.belanja_budget) }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-[#E2E8F0] overflow-hidden">
                                    <div class="h-full bg-[#2563EB] rounded-full" :style="{ width: `${pctNum(financeSummary.belanja_realization, financeSummary.belanja_budget)}%` }" />
                                </div>
                                <p class="mt-1 text-xs text-[#64748B]">dari anggaran {{ rupiah(financeSummary.belanja_budget) }}</p>
                            </div>
                        </div>

                        <p class="text-xs text-[#64748B]">Sumber: {{ financeSummary.data_source }}.</p>
                    </div>
                    <div v-else class="mt-6 space-y-3">
                        <p class="text-sm text-[#475569] leading-relaxed">
                            Ringkasan anggaran dan realisasi APBDes akan tampil di sini setelah dipublikasikan pemerintah desa.
                        </p>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <Link href="/transparansi" class="font-semibold text-[#1D4ED8] hover:underline">Buka halaman APBDes</Link>
                            <Link href="/ppid" class="font-semibold text-[#173B70] hover:underline">Ajukan permohonan informasi PPID</Link>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 min-w-0">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">Pembangunan Desa</h2>
                        <Link href="/pembangunan" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Semua kegiatan
                        </Link>
                    </div>

                    <div v-if="recentProjects.length > 0" class="divide-y divide-[#E2E8F0] mt-2">
                        <article v-for="proj in recentProjects" :key="proj.id" class="py-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <StatusBadge :label="projectStatusLabel(proj.status)" :tone="projectStatusTone(proj.status)" />
                                    <span class="text-xs text-[#64748B]">{{ proj.fiscal_year }}</span>
                                </div>
                                <span class="text-xs font-semibold text-[#173B70]">{{ proj.progress_percent }}%</span>
                            </div>
                            <h3 class="text-sm font-bold text-[#0F172A]">{{ proj.title }}</h3>
                            <div class="h-2 w-full rounded-full bg-[#E2E8F0] overflow-hidden">
                                <div class="h-full bg-[#2563EB] rounded-full" :style="{ width: `${Math.min(100, Math.max(0, proj.progress_percent))}%` }" />
                            </div>
                            <p class="text-xs text-[#475569]">{{ proj.sector }} · {{ rupiah(proj.budget_amount) }}</p>
                        </article>
                    </div>
                    <div v-else class="mt-6 space-y-3">
                        <p class="text-sm text-[#475569] leading-relaxed">
                            Daftar rencana dan progres fisik pembangunan desa akan ditampilkan setelah diinput perangkat desa.
                        </p>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <Link href="/pembangunan" class="font-semibold text-[#1D4ED8] hover:underline">Lihat halaman Pembangunan</Link>
                            <Link href="/peta" class="font-semibold text-[#173B70] hover:underline">Buka Peta Digital</Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="village.welcome_message" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
            <div class="relative overflow-hidden rounded-2xl border border-[#BFDBFE] bg-[#EFF6FF] p-6 sm:p-8 lg:p-10">
                <div class="desa-batik-layer desa-batik-light opacity-50" aria-hidden="true" />
                <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-3">
                        <h2 class="text-sm font-bold text-[#173B70]">
                            {{ village.welcome_title || 'Sambutan Kepala Desa' }}
                        </h2>
                        <img
                            v-if="village.village_head_photo_url"
                            :src="village.village_head_photo_url"
                            :alt="village.village_head_name || 'Kepala Desa'"
                            width="160"
                            height="160"
                            class="mt-4 w-28 h-28 rounded-lg object-cover border border-[#BFDBFE]"
                        />
                        <p class="mt-4 text-base font-bold text-[#0F172A]">
                            {{ village.village_head_name || 'Kepala Desa' }}
                        </p>
                        <p class="text-sm text-[#475569]">Kepala {{ village.name }}</p>
                    </div>

                    <div class="lg:col-span-9 min-w-0">
                        <blockquote class="text-base sm:text-xl text-[#0F172A] leading-relaxed whitespace-pre-line max-w-3xl">
                            {{ village.welcome_message }}
                        </blockquote>
                        <div class="mt-6 flex flex-wrap gap-5">
                            <Link href="/pemerintahan" class="text-sm font-semibold text-[#1D4ED8] hover:underline">
                                Lihat struktur pemerintahan dan lembaga desa
                            </Link>
                            <Link href="/profil" class="text-sm font-semibold text-[#173B70] hover:underline">
                                Visi, misi, dan wilayah dusun
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="umkms.length > 0 || tourism.length > 0" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-12">
            <div v-if="umkms.length > 0">
                <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                    <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">UMKM Unggulan Desa</h2>
                    <Link href="/ekonomi" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                        Semua UMKM
                    </Link>
                </div>
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <Link
                        v-for="u in umkms"
                        :key="u.id"
                        href="/ekonomi"
                        class="group bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col hover:border-[#2563EB] transition-colors"
                    >
                        <img v-if="u.photo_url" :src="u.photo_url" :alt="u.name" width="400" height="250" loading="lazy" class="w-full aspect-[16/10] object-cover bg-[#F1F5F9]" />
                        <div class="p-4 space-y-1.5">
                            <StatusBadge :label="u.category" tone="neutral" />
                            <p class="text-sm font-bold text-[#0F172A] group-hover:text-[#1D4ED8]">{{ u.name }}</p>
                            <p v-if="u.featured_products" class="text-xs text-[#475569] line-clamp-2">{{ u.featured_products }}</p>
                        </div>
                    </Link>
                </div>
            </div>

            <div v-if="tourism.length > 0">
                <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                    <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">Wisata & Potensi Desa</h2>
                    <Link href="/wisata" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                        Semua destinasi
                    </Link>
                </div>
                <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                    <Link
                        v-for="t in tourism"
                        :key="t.id"
                        href="/wisata"
                        class="group bg-white border border-[#E2E8F0] rounded-xl overflow-hidden flex flex-col hover:border-[#2563EB] transition-colors"
                    >
                        <img v-if="t.photo_url" :src="t.photo_url" :alt="t.name" width="480" height="300" loading="lazy" class="w-full aspect-[16/10] object-cover bg-[#F1F5F9]" />
                        <div class="p-4 space-y-1.5">
                            <StatusBadge :label="t.category" tone="warning" />
                            <p class="text-base font-bold text-[#0F172A] group-hover:text-[#1D4ED8]">{{ t.name }}</p>
                            <p class="text-xs text-[#475569]">
                                <span v-if="t.location">{{ t.location }}</span>
                                <span v-if="t.ticket_price"> · Tiket: {{ t.ticket_price }}</span>
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            <div class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 lg:gap-10">
                <div class="min-w-0">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-lg font-bold tracking-tight text-[#0F172A]">Agenda Kegiatan</h2>
                        <Link href="/agenda" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Semua
                        </Link>
                    </div>

                    <div v-if="upcomingEvents.length > 0" class="divide-y divide-[#E2E8F0] mt-2">
                        <article v-for="ev in upcomingEvents" :key="ev.id" class="py-4 flex items-start gap-4">
                            <div class="w-12 shrink-0 text-center pt-0.5">
                                <p class="text-xl font-bold leading-none text-[#173B70]">{{ dayNumber(ev.start_date) }}</p>
                                <p class="mt-1 text-[11px] font-semibold text-[#475569]">{{ monthShort(ev.start_date) }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-bold text-[#0F172A] leading-snug">
                                    <Link :href="`/agenda/${ev.slug}`" class="hover:text-[#1D4ED8] hover:underline">
                                        {{ ev.title }}
                                    </Link>
                                </h3>
                                <p class="mt-1 text-xs text-[#475569]">
                                    {{ ev.location }}
                                    <template v-if="ev.start_time"> · {{ formatTime(ev.start_time) }} WIB</template>
                                </p>
                                <p class="mt-0.5 text-xs font-medium text-[#1D4ED8]">
                                    {{ eventStatusLabel(ev.status) }}
                                </p>
                            </div>
                        </article>
                    </div>
                    <p v-else class="mt-5 text-sm text-[#475569]">
                        Belum ada agenda mendatang yang dijadwalkan.
                    </p>
                </div>

                <div class="min-w-0">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-lg font-bold tracking-tight text-[#0F172A]">Jadwal Posyandu</h2>
                        <Link href="/kesehatan" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Semua
                        </Link>
                    </div>

                    <div v-if="posyanduActivities.length > 0" class="divide-y divide-[#E2E8F0] mt-2">
                        <article v-for="act in posyanduActivities" :key="act.id" class="py-4 space-y-1">
                            <p class="text-xs font-semibold text-[#1D4ED8]">
                                {{ formatDate(act.activity_date) }}
                                <span v-if="act.activity_time"> · {{ act.activity_time }}</span>
                            </p>
                            <h3 class="text-sm font-bold text-[#0F172A]">{{ act.title }}</h3>
                            <p v-if="act.location" class="text-xs text-[#475569]">{{ act.location }}</p>
                        </article>
                    </div>
                    <p v-else class="mt-5 text-sm text-[#475569]">
                        Jadwal kegiatan Posyandu belum diumumkan untuk periode ini.
                    </p>
                </div>

                <div class="min-w-0 md:col-span-2 lg:col-span-1">
                    <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                        <h2 class="text-lg font-bold tracking-tight text-[#0F172A]">Perangkat Desa</h2>
                        <Link href="/pemerintahan" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                            Selengkapnya
                        </Link>
                    </div>

                    <ul v-if="officials.length > 0" class="divide-y divide-[#E2E8F0] mt-2">
                        <li
                            v-for="person in officials"
                            :key="person.id"
                            class="py-3.5 flex items-center justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#0F172A] truncate">{{ person.name }}</p>
                                <p class="text-xs text-[#475569] truncate">{{ person.position }}</p>
                            </div>
                            <span v-if="person.phone_public" class="text-xs font-medium text-[#475569] shrink-0">
                                {{ person.phone_public }}
                            </span>
                        </li>
                    </ul>
                    <p v-else class="mt-5 text-sm text-[#475569]">
                        Data perangkat desa belum dilengkapi.
                    </p>
                </div>
            </div>
        </section>

        <section
            v-if="galleries.length > 0"
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12"
        >
            <div class="rounded-2xl border border-[#E2E8F0] bg-white/95 p-5 sm:p-7">
            <div class="flex items-baseline justify-between gap-4 pb-3 border-b-2 border-[#0F172A]">
                <h2 class="text-xl font-bold tracking-tight text-[#0F172A]">Galeri Dokumentasi</h2>
                <Link href="/galeri" class="text-sm font-semibold text-[#1D4ED8] hover:underline whitespace-nowrap">
                    Semua album
                </Link>
            </div>

            <div v-if="galleriesWithCovers.length > 0" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <Link
                    v-for="album in galleriesWithCovers"
                    :key="album.id"
                    :href="`/galeri/${album.slug}`"
                    class="group block"
                >
                    <div class="aspect-[4/3] overflow-hidden rounded-lg bg-[#E2E8F0]">
                        <img
                            :src="album.cover_url!"
                            :alt="album.title"
                            width="400"
                            height="300"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        />
                    </div>
                    <p class="mt-2.5 text-sm font-bold text-[#0F172A] group-hover:text-[#1D4ED8]">
                        {{ album.title }}
                    </p>
                    <p class="text-xs text-[#475569]">
                        {{ galleryCategoryLabel(album.category) }} · {{ album.items_count ?? 0 }} media
                    </p>
                </Link>
            </div>

            <ul v-else class="mt-2 divide-y divide-[#E2E8F0]">
                <li
                    v-for="album in galleries"
                    :key="album.id"
                    class="py-4 flex items-center justify-between gap-4"
                >
                    <div class="min-w-0">
                        <Link :href="`/galeri/${album.slug}`" class="text-base font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">
                            {{ album.title }}
                        </Link>
                        <p class="text-xs text-[#475569] mt-0.5">{{ galleryCategoryLabel(album.category) }}</p>
                    </div>
                    <span class="text-xs font-medium text-[#475569] shrink-0">{{ album.items_count ?? 0 }} media</span>
                </li>
            </ul>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
            <div class="relative overflow-hidden rounded-2xl border border-[#BFDBFE] bg-[#173B70] p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="desa-batik-layer desa-batik-dark" aria-hidden="true" />
                <div class="relative max-w-2xl">
                    <h2 class="text-xl sm:text-2xl font-bold text-white">Butuh Bantuan atau Layanan Kantor Desa?</h2>
                    <p class="mt-2 text-sm sm:text-base text-[#E2E8F0]">
                        Gunakan kanal resmi untuk mengurus administrasi surat, menyampaikan pengaduan, atau memberi penilaian kualitas pelayanan desa.
                    </p>
                </div>
                <div class="relative flex flex-col sm:flex-row sm:flex-wrap gap-3 shrink-0">
                    <Link
                        href="/layanan-surat"
                        class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-lg bg-white text-[#173B70] text-sm font-semibold hover:bg-[#EFF6FF] transition-colors"
                    >
                        Ajukan Surat
                    </Link>
                    <Link
                        href="/survei"
                        class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-lg border border-white/30 bg-white/10 text-white text-sm font-semibold hover:bg-white/20 transition-colors"
                    >
                        Isi Survei Kepuasan
                    </Link>
                    <a
                        v-if="whatsappLink"
                        :href="whatsappLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-lg bg-[#15803D] text-white text-sm font-semibold hover:bg-[#166534] transition-colors"
                    >
                        WhatsApp Kantor
                    </a>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
