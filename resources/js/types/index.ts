export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    village_id: number | null;
    is_super_admin: boolean;
    roles: string[];
    permissions: string[];
}

export interface TenantSummary {
    id: number;
    slug: string;
    name: string;
    code: string | null;
    district: string;
    regency: string;
    province: string;
    tagline: string | null;
    address: string | null;
    postal_code: string | null;
    phone: string | null;
    whatsapp_number: string | null;
    email: string | null;
    service_hours: string | null;
    primary_color: string;
    logo_url: string | null;
    banner_url: string | null;
    website_title: string | null;
    meta_description: string | null;
    instagram_url: string | null;
    facebook_url: string | null;
    youtube_url: string | null;
    office_lat: string | null;
    office_lng: string | null;
    is_active: boolean;
}

export interface MenuPage {
    id: number;
    title: string;
    slug: string;
}

export interface SharedProps {
    auth: {
        user: AuthUser | null;
    };
    tenant: TenantSummary | null;
    menuPages: MenuPage[];
    flash: {
        success: string | null;
        error: string | null;
        status: string | null;
    };
    appUrl: string;
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface PostCategory {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    posts_count?: number;
}

export interface Post {
    id: number;
    title: string;
    slug: string;
    post_category_id: number | null;
    excerpt: string | null;
    content: string;
    thumbnail_url: string | null;
    status: 'draft' | 'published' | 'scheduled';
    is_featured: boolean;
    published_at: string | null;
    meta_title: string | null;
    meta_description: string | null;
    views_count: number;
    created_at: string;
    category?: PostCategory | null;
    author?: { id: number; name: string } | null;
}

export interface Announcement {
    id: number;
    title: string;
    slug: string;
    category: 'pemerintahan' | 'bantuan' | 'pelayanan' | 'kegiatan' | 'darurat';
    content: string;
    is_pinned: boolean;
    status: 'draft' | 'published';
    published_at: string | null;
    expires_at: string | null;
    created_at: string;
    author?: { id: number; name: string } | null;
}

export interface VillageEvent {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    location: string;
    person_in_charge: string | null;
    start_date: string;
    end_date: string | null;
    start_time: string | null;
    end_time: string | null;
    status: 'upcoming' | 'ongoing' | 'completed' | 'cancelled';
    thumbnail_url: string | null;
    author?: { id: number; name: string } | null;
}

export interface GalleryItem {
    id: number;
    gallery_id: number;
    media_type: 'photo' | 'video';
    file_url: string | null;
    video_url: string | null;
    caption: string | null;
    sort_order: number;
}

export interface Gallery {
    id: number;
    title: string;
    slug: string;
    category: 'kegiatan' | 'pembangunan' | 'wisata' | 'pemerintahan';
    description: string | null;
    cover_url: string | null;
    is_published: boolean;
    items_count?: number;
    items?: GalleryItem[];
    created_at: string;
}

export interface StaticPage {
    id: number;
    title: string;
    slug: string;
    content: string;
    meta_title: string | null;
    meta_description: string | null;
    is_published: boolean;
    show_in_menu: boolean;
    sort_order: number;
    updated_at: string;
}

export interface Official {
    id: number;
    name: string;
    position: string;
    position_group: 'kepala_desa' | 'sekretaris' | 'kasi_kaur' | 'kadus' | 'bpd' | 'staff';
    nip: string | null;
    term_period: string | null;
    term_start: string | null;
    term_end: string | null;
    duties: string | null;
    career_history: string | null;
    phone_public: string | null;
    photo_url: string | null;
    sort_order: number;
    is_active: boolean;
}

export interface Institution {
    id: number;
    name: string;
    acronym: string | null;
    type: string;
    head_name: string | null;
    member_count: number | null;
    description: string | null;
    work_program: string | null;
    contact_info: string | null;
    is_active: boolean;
    sort_order: number;
}

export interface RtItem {
    id: number;
    rw_id: number;
    number: string;
    head_name: string | null;
}

export interface RwItem {
    id: number;
    dusun_id: number;
    number: string;
    head_name: string | null;
    rts: RtItem[];
}

export interface DusunItem {
    id: number;
    name: string;
    code: string | null;
    head_name: string | null;
    description: string | null;
    sort_order: number;
    rws: RwItem[];
}

export interface AuditLogItem {
    id: number;
    action: string;
    description: string;
    auditable_type: string | null;
    auditable_id: number | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string;
    user?: { id: number; name: string; email?: string } | null;
    village?: { id: number; name: string } | null;
}
