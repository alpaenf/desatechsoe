import type { AuthUser } from '@/types';

export function formatDate(value: string | null | undefined, withTime = false): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;

    const options: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    };

    if (withTime) {
        options.hour = '2-digit';
        options.minute = '2-digit';
    }

    return new Intl.DateTimeFormat('id-ID', options).format(date);
}

export function formatTime(value: string | null | undefined): string {
    if (!value) return '';
    return value.slice(0, 5);
}

export function hasPermission(user: AuthUser | null | undefined, permission: string): boolean {
    if (!user) return false;
    if (user.is_super_admin || user.permissions.includes('*')) return true;
    return user.permissions.includes(permission);
}

export function roleLabel(role: string): string {
    const map: Record<string, string> = {
        platform_super_admin: 'Administrator Sistem',
        kepala_desa: 'Kepala Desa',
        sekretaris_desa: 'Sekretaris Desa',
        kasi_kaur: 'Kasi / Kaur',
        kepala_dusun: 'Kepala Dusun',
        operator_desa: 'Operator Desa',
        admin_konten: 'Admin Konten',
        admin_bumdes: 'Admin BUMDes',
        petugas_ppid: 'Petugas PPID',
        warga: 'Warga',
        pengunjung: 'Pengunjung',
    };
    return map[role] ?? role;
}

export function positionGroupLabel(group: string): string {
    const map: Record<string, string> = {
        kepala_desa: 'Kepala Desa',
        sekretaris: 'Sekretaris Desa',
        kasi_kaur: 'Kasi dan Kaur',
        kadus: 'Kepala Dusun',
        bpd: 'BPD',
        staff: 'Staf',
    };
    return map[group] ?? group;
}

export function announcementCategoryLabel(category: string): string {
    const map: Record<string, string> = {
        pemerintahan: 'Pemerintahan',
        bantuan: 'Bantuan',
        pelayanan: 'Pelayanan',
        kegiatan: 'Kegiatan',
        darurat: 'Darurat',
    };
    return map[category] ?? category;
}

export function galleryCategoryLabel(category: string): string {
    const map: Record<string, string> = {
        kegiatan: 'Kegiatan',
        pembangunan: 'Pembangunan',
        wisata: 'Wisata',
        pemerintahan: 'Pemerintahan',
    };
    return map[category] ?? category;
}

export function eventStatusLabel(status: string): string {
    const map: Record<string, string> = {
        upcoming: 'Akan Datang',
        ongoing: 'Berlangsung',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
    };
    return map[status] ?? status;
}

export function postStatusLabel(status: string): string {
    const map: Record<string, string> = {
        draft: 'Draft',
        published: 'Terbit',
        scheduled: 'Terjadwal',
    };
    return map[status] ?? status;
}

export function letterStatusLabel(status: string): string {
    const map: Record<string, string> = {
        draft: 'Draft',
        submitted: 'Masuk',
        under_review: 'Diproses',
        need_revision: 'Perlu Revisi',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
    };
    return map[status] ?? status;
}

export function letterStatusTone(status: string): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
    switch (status) {
        case 'completed':
        case 'approved':
            return 'success';
        case 'need_revision':
            return 'warning';
        case 'rejected':
        case 'cancelled':
            return 'danger';
        case 'submitted':
        case 'under_review':
            return 'info';
        default:
            return 'neutral';
    }
}

export function mutationTypeLabel(type: string): string {
    const map: Record<string, string> = {
        lahir: 'Kelahiran',
        meninggal: 'Kematian',
        datang: 'Penduduk Datang',
        pindah: 'Penduduk Pindah',
        perubahan_data: 'Perubahan Data',
    };
    return map[type] ?? type;
}

export function maskNik(nik: string | null | undefined): string {
    if (!nik || nik.length < 8) return '****';
    return `${nik.slice(0, 4)}${'*'.repeat(Math.max(0, nik.length - 8))}${nik.slice(-4)}`;
}

export function initials(name: string): string {
    const words = name
        .replace(/Desa\s+/i, '')
        .replace(/[^a-zA-Z0-9\s]/g, '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);

    if (words.length === 0) return 'DO';
    if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
    return (words[0][0] + words[1][0]).toUpperCase();
}
