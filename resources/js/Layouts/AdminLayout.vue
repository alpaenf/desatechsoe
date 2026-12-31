<script setup lang="ts">
import { computed, ref, nextTick, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Newspaper,
    Megaphone,
    Calendar,
    Images,
    FileText,
    Users,
    Building2,
    Map,
    UserCog,
    Settings,
    ClipboardList,
    Menu,
    X,
    LogOut,
    ExternalLink,
    PanelLeftClose,
    PanelLeftOpen,
    ShieldCheck,
    IdCard,
    BarChart3,
    ArrowLeftRight,
    FileCheck2,
    FileCog,
    Home,
    Wallet,
    FolderOpen,
    Scale,
    MessageSquareWarning,
    Star,
    BookOpen,
    HardHat,
    MapPin,
    Store,
    Mountain,
    Briefcase,
    HeartHandshake,
    HeartPulse,
    Library,
    Bell,
    LineChart,
    ChevronDown,
    ChevronRight,
    User,
} from 'lucide-vue-next';
import ToastBanner from '@/Components/ToastBanner.vue';
import { hasPermission, initials, roleLabel } from '@/utils/format';
import type { SharedProps } from '@/types';

defineProps<{
    title: string;
    subtitle?: string;
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.tenant);

const sidebarCollapsed = ref(false);
const mobileOpen = ref(false);
const userMenuOpen = ref(false);
const mobileTriggerRef = ref<HTMLButtonElement | null>(null);
const userMenuRef = ref<HTMLDivElement | null>(null);

interface NavItem {
    label: string;
    href: string;
    icon: unknown;
    show: boolean;
}

interface NavGroup {
    label: string;
    items: NavItem[];
}

const navGroups = computed<NavGroup[]>(() => {
    const u = user.value;
    const hasTenant = Boolean(tenant.value);

    const groups: NavGroup[] = [
        {
            label: 'Utama',
            items: [
                {
                    label: 'Dashboard',
                    href: '/admin',
                    icon: LayoutDashboard,
                    show: true,
                },
            ],
        },
        {
            label: 'Kependudukan',
            items: [
                {
                    label: 'Statistik Penduduk',
                    href: '/admin/population/stats',
                    icon: BarChart3,
                    show: hasTenant && hasPermission(u, 'population.view'),
                },
                {
                    label: 'Data Penduduk',
                    href: '/admin/residents',
                    icon: IdCard,
                    show: hasTenant && hasPermission(u, 'population.view'),
                },
                {
                    label: 'Kartu Keluarga',
                    href: '/admin/family-cards',
                    icon: Home,
                    show: hasTenant && hasPermission(u, 'families.view'),
                },
                {
                    label: 'Mutasi Penduduk',
                    href: '/admin/mutations',
                    icon: ArrowLeftRight,
                    show: hasTenant && hasPermission(u, 'mutations.view'),
                },
            ],
        },
        {
            label: 'Layanan Surat',
            items: [
                {
                    label: 'Permohonan Surat',
                    href: '/admin/letters',
                    icon: FileCheck2,
                    show: hasTenant && hasPermission(u, 'letters.view'),
                },
                {
                    label: 'Jenis & Template',
                    href: '/admin/letter-types',
                    icon: FileCog,
                    show: hasTenant && (hasPermission(u, 'letters.manage_types') || hasPermission(u, 'letters.view')),
                },
            ],
        },
        {
            label: 'Transparansi & Publik',
            items: [
                {
                    label: 'APBDes & Keuangan',
                    href: '/admin/finance',
                    icon: Wallet,
                    show: hasTenant && hasPermission(u, 'finance.view'),
                },
                {
                    label: 'PPID & DIP/DIK',
                    href: '/admin/ppid',
                    icon: FolderOpen,
                    show: hasTenant && hasPermission(u, 'ppid.view'),
                },
                {
                    label: 'JDIH Desa',
                    href: '/admin/legal-documents',
                    icon: Scale,
                    show: hasTenant && hasPermission(u, 'legal.manage'),
                },
                {
                    label: 'Pengaduan & Aspirasi',
                    href: '/admin/complaints',
                    icon: MessageSquareWarning,
                    show: hasTenant && hasPermission(u, 'complaints.view'),
                },
                {
                    label: 'Survei Kepuasan',
                    href: '/admin/surveys',
                    icon: Star,
                    show: hasTenant && hasPermission(u, 'surveys.manage'),
                },
                {
                    label: 'Buku Tamu',
                    href: '/admin/guestbook',
                    icon: BookOpen,
                    show: hasTenant && hasPermission(u, 'guestbook.view'),
                },
            ],
        },
        {
            label: 'Smart Village',
            items: [
                {
                    label: 'Pembangunan',
                    href: '/admin/development',
                    icon: HardHat,
                    show: hasTenant && hasPermission(u, 'development.view'),
                },
                {
                    label: 'Peta Digital',
                    href: '/admin/maps',
                    icon: MapPin,
                    show: hasTenant && hasPermission(u, 'maps.manage'),
                },
                {
                    label: 'UMKM & BUMDes',
                    href: '/admin/economy',
                    icon: Store,
                    show: hasTenant && hasPermission(u, 'economy.view'),
                },
                {
                    label: 'Wisata Desa',
                    href: '/admin/tourism',
                    icon: Mountain,
                    show: hasTenant && hasPermission(u, 'tourism.manage'),
                },
                {
                    label: 'Lowongan & Pelatihan',
                    href: '/admin/jobs',
                    icon: Briefcase,
                    show: hasTenant && hasPermission(u, 'jobs.manage'),
                },
                {
                    label: 'Sosial & CSR',
                    href: '/admin/social-programs',
                    icon: HeartHandshake,
                    show: hasTenant && hasPermission(u, 'social.manage'),
                },
                {
                    label: 'Posyandu & Kesehatan',
                    href: '/admin/health',
                    icon: HeartPulse,
                    show: hasTenant && hasPermission(u, 'health.view'),
                },
                {
                    label: 'Perpustakaan Digital',
                    href: '/admin/library',
                    icon: Library,
                    show: hasTenant && hasPermission(u, 'library.manage'),
                },
                {
                    label: 'Notifikasi & Template',
                    href: '/admin/notifications',
                    icon: Bell,
                    show: hasTenant && hasPermission(u, 'notifications.manage'),
                },
                {
                    label: 'Analitik Lanjutan',
                    href: '/admin/analytics',
                    icon: LineChart,
                    show: hasTenant && hasPermission(u, 'analytics.view'),
                },
            ],
        },
        {
            label: 'Publikasi Desa',
            items: [
                {
                    label: 'Berita',
                    href: '/admin/posts',
                    icon: Newspaper,
                    show: hasTenant && hasPermission(u, 'posts.view'),
                },
                {
                    label: 'Pengumuman',
                    href: '/admin/announcements',
                    icon: Megaphone,
                    show: hasTenant && hasPermission(u, 'announcements.view'),
                },
                {
                    label: 'Agenda Kegiatan',
                    href: '/admin/events',
                    icon: Calendar,
                    show: hasTenant && hasPermission(u, 'events.view'),
                },
                {
                    label: 'Galeri',
                    href: '/admin/galleries',
                    icon: Images,
                    show: hasTenant && hasPermission(u, 'galleries.view'),
                },
                {
                    label: 'Halaman Statis',
                    href: '/admin/pages',
                    icon: FileText,
                    show: hasTenant && hasPermission(u, 'pages.view'),
                },
            ],
        },
        {
            label: 'Pemerintahan',
            items: [
                {
                    label: 'Wilayah Dusun/RT/RW',
                    href: '/admin/wilayah',
                    icon: Map,
                    show: hasTenant && hasPermission(u, 'territory.view'),
                },
                {
                    label: 'Perangkat Desa',
                    href: '/admin/officials',
                    icon: Users,
                    show: hasTenant && hasPermission(u, 'officials.view'),
                },
                {
                    label: 'Lembaga Desa',
                    href: '/admin/institutions',
                    icon: Building2,
                    show: hasTenant && hasPermission(u, 'institutions.view'),
                },
            ],
        },
        {
            label: 'Sistem',
            items: [
                {
                    label: 'Pengaturan Desa',
                    href: '/admin/settings',
                    icon: Settings,
                    show: hasTenant && hasPermission(u, 'settings.view'),
                },
                {
                    label: 'Pengguna & Role',
                    href: '/admin/users',
                    icon: UserCog,
                    show: hasTenant && hasPermission(u, 'users.view'),
                },
                {
                    label: 'Audit Log',
                    href: '/admin/audit-logs',
                    icon: ClipboardList,
                    show: hasTenant && hasPermission(u, 'audit_logs.view'),
                },
                {
                    label: 'Profil Akun',
                    href: '/admin/profile',
                    icon: ShieldCheck,
                    show: true,
                },
            ],
        },
    ];

    return groups
        .map((group) => ({ ...group, items: group.items.filter((i) => i.show) }))
        .filter((group) => group.items.length > 0);
});

function isActive(href: string): boolean {
    const current = page.url.split('?')[0];
    if (href === '/admin') return current === '/admin';
    return current === href || current.startsWith(`${href}/`);
}

function logout() {
    router.post('/logout');
}

function closeMobile() {
    mobileOpen.value = false;
    nextTick(() => mobileTriggerRef.value?.focus());
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        if (userMenuOpen.value) {
            userMenuOpen.value = false;
        } else if (mobileOpen.value) {
            closeMobile();
        }
    }
}

function handleClickOutside(event: MouseEvent) {
    if (userMenuRef.value && !userMenuRef.value.contains(event.target as Node)) {
        userMenuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
    document.addEventListener('click', handleClickOutside);
});
onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-[#F8FAFC] text-[#0F172A] flex">
        <a href="#admin-main" class="desa-skip-link">Loncat ke konten utama</a>

        <aside
            class="hidden lg:flex lg:flex-col shrink-0 sticky top-0 h-screen overflow-hidden bg-white text-[#0F172A] transition-[width] duration-200 border-r border-[#E2E8F0]"
            :class="sidebarCollapsed ? 'w-[72px]' : 'w-60'"
            aria-label="Navigasi admin"
        >
            <div class="h-16 shrink-0 px-4 flex items-center border-b border-[#E2E8F0]">
                <Link href="/admin" class="min-w-0 leading-tight">
                    <p
                        v-if="!sidebarCollapsed"
                        class="text-base font-bold tracking-tight text-[#173B70] truncate"
                    >
                        DesaOne
                    </p>
                    <p
                        v-else
                        class="text-base font-bold text-[#173B70] text-center w-full"
                        aria-label="DesaOne"
                    >
                        D
                    </p>
                    <p v-if="!sidebarCollapsed" class="text-xs text-[#64748B] truncate">
                        {{ tenant?.name ?? 'Admin Desa' }}
                    </p>
                </Link>
            </div>

            <nav class="flex-1 overflow-y-auto no-scrollbar py-3 px-3 space-y-4">
                <div v-for="group in navGroups" :key="group.label">
                    <p
                        v-if="!sidebarCollapsed"
                        class="px-2.5 mb-1.5 text-xs font-semibold text-[#64748B]"
                    >
                        {{ group.label }}
                    </p>
                    <ul class="space-y-1">
                        <li v-for="item in group.items" :key="item.href">
                            <Link
                                :href="item.href"
                                :title="sidebarCollapsed ? item.label : undefined"
                                :aria-label="sidebarCollapsed ? item.label : undefined"
                                :aria-current="isActive(item.href) ? 'page' : undefined"
                                class="min-h-[40px] px-2.5 flex items-center gap-2.5 rounded-lg text-sm transition-colors"
                                :class="
                                    isActive(item.href)
                                        ? 'bg-[#2563EB] text-white font-semibold'
                                        : 'text-[#334155] font-medium hover:bg-[#F8FAFC] hover:text-[#0F172A]'
                                "
                            >
                                <component
                                    :is="item.icon"
                                    class="w-4 h-4 shrink-0"
                                    :class="isActive(item.href) ? 'text-white' : 'text-[#64748B]'"
                                    aria-hidden="true"
                                />
                                <span v-if="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="shrink-0 p-2.5 border-t border-[#E2E8F0]">
                <button
                    type="button"
                    class="w-full h-9 px-2.5 flex items-center gap-2.5 rounded-lg text-[13px] font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A]"
                    :aria-expanded="!sidebarCollapsed"
                    :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                >
                    <PanelLeftOpen v-if="sidebarCollapsed" class="w-4 h-4 shrink-0 text-[#64748B]" aria-hidden="true" />
                    <PanelLeftClose v-else class="w-4 h-4 shrink-0 text-[#64748B]" aria-hidden="true" />
                    <span v-if="!sidebarCollapsed">Ciutkan Menu</span>
                </button>
            </div>
        </aside>

        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-50 lg:hidden flex"
            role="dialog"
            aria-modal="true"
            aria-label="Menu admin"
        >
            <div class="fixed inset-0 bg-[#0F172A]/50" @click="closeMobile" />
            <div class="relative w-72 max-w-[85vw] bg-white text-[#0F172A] flex flex-col h-full shadow-xl border-r border-[#E2E8F0]">
                <div class="h-16 px-4 flex items-center justify-between border-b border-[#E2E8F0]">
                    <div class="min-w-0 leading-tight">
                        <p class="text-base font-bold text-[#173B70] truncate">DesaOne</p>
                        <p class="text-xs text-[#64748B] truncate">{{ tenant?.name ?? 'Admin Desa' }}</p>
                    </div>
                    <button
                        type="button"
                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-[#475569] hover:bg-[#F8FAFC]"
                        aria-label="Tutup menu"
                        @click="closeMobile"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto no-scrollbar py-3 px-3 space-y-4">
                    <div v-for="group in navGroups" :key="group.label">
                        <p class="px-2.5 mb-1.5 text-xs font-semibold text-[#64748B]">{{ group.label }}</p>
                        <ul class="space-y-0.5">
                            <li v-for="item in group.items" :key="item.href">
                                <Link
                                    :href="item.href"
                                    class="min-h-[40px] px-3 flex items-center gap-3 rounded-lg text-sm"
                                    :class="
                                        isActive(item.href)
                                            ? 'bg-[#2563EB] text-white font-semibold'
                                            : 'text-[#334155] font-medium hover:bg-[#F8FAFC]'
                                    "
                                    @click="mobileOpen = false"
                                >
                                    <component
                                        :is="item.icon"
                                        class="w-4 h-4 shrink-0"
                                        :class="isActive(item.href) ? 'text-white' : 'text-[#64748B]'"
                                        aria-hidden="true"
                                    />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-[#E2E8F0] px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        ref="mobileTriggerRef"
                        type="button"
                        class="lg:hidden min-h-[40px] px-3 inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                        :aria-expanded="mobileOpen"
                        @click="mobileOpen = true"
                    >
                        <Menu class="w-5 h-5" aria-hidden="true" />
                        <span>Menu</span>
                    </button>

                    <div class="hidden sm:flex items-center gap-1.5 min-w-0 text-sm">
                        <span class="font-medium text-[#64748B] truncate">{{ tenant?.name ?? 'DesaOne' }}</span>
                        <ChevronRight class="w-4 h-4 text-[#94A3B8] shrink-0" aria-hidden="true" />
                        <span class="font-semibold text-[#0F172A] truncate">{{ title }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a
                        v-if="tenant"
                        href="/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden sm:inline-flex h-9 px-3 items-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] hover:text-[#173B70] hover:bg-[#F8FAFC] transition-colors whitespace-nowrap"
                    >
                        <span>Lihat Portal</span>
                        <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                    </a>

                    <span v-if="tenant" class="hidden sm:block h-6 w-px bg-[#E2E8F0]" aria-hidden="true" />

                    <div ref="userMenuRef" class="relative">
                        <button
                            type="button"
                            class="h-10 pl-1.5 pr-2.5 inline-flex items-center gap-2.5 rounded-lg hover:bg-[#F8FAFC] transition-colors"
                            :aria-expanded="userMenuOpen"
                            aria-haspopup="menu"
                            aria-label="Menu akun pengguna"
                            @click.stop="userMenuOpen = !userMenuOpen"
                        >
                            <span class="w-8 h-8 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#173B70] text-xs font-bold inline-flex items-center justify-center shrink-0">
                                {{ user?.name ? initials(user.name) : 'AD' }}
                            </span>
                            <span class="hidden md:flex flex-col text-left leading-tight max-w-[170px]">
                                <span class="text-sm font-semibold text-[#0F172A] truncate">{{ user?.name }}</span>
                                <span class="text-xs text-[#64748B] truncate">
                                    {{ user?.roles?.[0] ? roleLabel(user.roles[0]) : 'Pengguna' }}
                                </span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 text-[#64748B] shrink-0 transition-transform duration-150"
                                :class="userMenuOpen ? 'rotate-180' : ''"
                                aria-hidden="true"
                            />
                        </button>

                        <div
                            v-if="userMenuOpen"
                            role="menu"
                            class="absolute right-0 mt-2 w-60 rounded-xl bg-white border border-[#E2E8F0] shadow-lg py-1.5 z-50"
                        >
                            <div class="px-4 py-2.5 border-b border-[#E2E8F0]">
                                <p class="text-sm font-semibold text-[#0F172A] truncate">{{ user?.name }}</p>
                                <p class="text-xs text-[#475569] truncate">
                                    {{ user?.roles?.[0] ? roleLabel(user.roles[0]) : 'Pengguna' }}
                                </p>
                                <p v-if="user?.email" class="text-xs text-[#64748B] truncate mt-0.5">{{ user.email }}</p>
                            </div>

                            <div class="py-1">
                                <Link
                                    href="/admin/profile"
                                    role="menuitem"
                                    class="px-4 py-2 flex items-center gap-2.5 text-sm text-[#334155] hover:bg-[#F8FAFC] hover:text-[#0F172A]"
                                    @click="userMenuOpen = false"
                                >
                                    <User class="w-4 h-4 text-[#64748B]" aria-hidden="true" />
                                    <span>Profil Akun</span>
                                </Link>
                                <a
                                    v-if="tenant"
                                    href="/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    role="menuitem"
                                    class="sm:hidden px-4 py-2 flex items-center gap-2.5 text-sm text-[#334155] hover:bg-[#F8FAFC] hover:text-[#0F172A]"
                                    @click="userMenuOpen = false"
                                >
                                    <ExternalLink class="w-4 h-4 text-[#64748B]" aria-hidden="true" />
                                    <span>Lihat Portal</span>
                                </a>
                            </div>

                            <div class="pt-1 border-t border-[#E2E8F0]">
                                <button
                                    type="button"
                                    role="menuitem"
                                    class="w-full px-4 py-2 flex items-center gap-2.5 text-sm font-medium text-[#B91C1C] hover:bg-[#FEF2F2] text-left"
                                    @click="logout"
                                >
                                    <LogOut class="w-4 h-4" aria-hidden="true" />
                                    <span>Keluar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main id="admin-main" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold tracking-tight text-[#0F172A]">{{ title }}</h1>
                        <p v-if="subtitle" class="mt-1 text-sm text-[#475569]">{{ subtitle }}</p>
                    </div>
                    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>

                <ToastBanner :success="page.props.flash.success" :error="page.props.flash.error" />

                <slot />
            </main>
        </div>
    </div>
</template>
