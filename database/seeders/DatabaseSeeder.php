<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Dusun;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\Official;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $village = Village::firstOrCreate(
            ['slug' => 'ciwuni'],
            [
                'name' => 'Desa Ciwuni',
                'code' => null,
                'district' => 'Kesugihan Kidul',
                'regency' => 'Kabupaten Cilacap',
                'province' => 'Jawa Tengah',
                'address' => 'Kantor Pemerintah Desa Ciwuni, Kecamatan Kesugihan Kidul, Kabupaten Cilacap',
                'postal_code' => null,
                'phone' => null,
                'whatsapp_number' => null,
                'email' => 'pemdes@ciwuni.desa.id',
                'tagline' => 'Satu Platform, Untuk Kemajuan Desa.',
                'primary_color' => '#2563EB',
                'service_hours' => 'Senin sampai Jumat, 08.00 - 15.00 WIB',
                'website_title' => 'Desa Ciwuni | Portal Resmi Pemerintah Desa',
                'meta_description' => 'Portal informasi publik, berita desa, struktur pemerintahan, dan layanan administrasi Desa Ciwuni, Kecamatan Kesugihan Kidul, Kabupaten Cilacap.',
                'welcome_title' => 'Sambutan Kepala Desa',
                'welcome_message' => 'Selamat datang di portal resmi Pemerintah Desa Ciwuni. Melalui layanan digital ini, masyarakat dapat memperoleh informasi profil desa, pengumuman pelayanan, jadwal kegiatan, serta kabar resmi pemerintahan desa secara terbuka dan terstruktur.',
                'village_head_name' => null,
                'village_head_photo_path' => is_file(storage_path('app/public/defaults/kades-avatar.jpg')) ? 'defaults/kades-avatar.jpg' : null,
                'banner_path' => is_file(storage_path('app/public/defaults/news-portal.jpg')) ? 'defaults/news-portal.jpg' : null,
                'history' => 'Pemerintah Desa Ciwuni berkomitmen mendokumentasikan sejarah dan perkembangan wilayah desa secara terbuka bagi seluruh masyarakat.',
                'origin_story' => 'Arsip asal-usul wilayah desa dihimpun dari dokumen resmi pemerintahan desa.',
                'vision' => 'Mewujudkan tata kelola pemerintahan desa yang transparan, tertib administrasi, dan mudah diakses oleh masyarakat.',
                'mission' => "1. Menyelenggarakan pelayanan administrasi desa yang jelas dan tepat waktu.\n2. Menyediakan informasi publik desa secara terbuka melalui portal digital.\n3. Mendukung koordinasi antar lembaga kemasyarakatan dan perangkat wilayah.",
                'geographic_info' => 'Desa Ciwuni terletak di wilayah Kecamatan Kesugihan Kidul, Kabupaten Cilacap, Provinsi Jawa Tengah.',
                'demographic_summary' => null,
                'north_boundary' => '-',
                'south_boundary' => '-',
                'east_boundary' => '-',
                'west_boundary' => '-',
                'social_condition' => 'Kegiatan sosial masyarakat berjalan melalui koordinasi pemerintah desa, BPD, LPMD, PKK, Karang Taruna, serta pengurus RT/RW.',
                'economic_condition' => 'Perekonomian warga bertumpu pada sektor pertanian, usaha rumah tangga, dan perdagangan lokal.',
                'education_condition' => 'Pemerintah desa mendukung akses pendidikan dasar dan kegiatan belajar masyarakat di lingkungan dusun.',
                'natural_resources' => 'Lahan pertanian, pekarangan produktif, dan sumber daya air wilayah desa.',
                'human_resources' => 'Partisipasi aktif perangkat desa, kader kelembagaan, pemuda, dan warga dalam pembangunan wilayah.',
                'is_active' => true,
            ]
        );

        $roleUsers = [
            ['email' => 'admin@desaone.test', 'name' => 'Administrator Sistem DesaOne', 'role' => 'platform_super_admin'],
            ['email' => 'kades@ciwuni.test', 'name' => 'Kepala Desa Ciwuni', 'role' => 'kepala_desa'],
            ['email' => 'sekdes@ciwuni.test', 'name' => 'Sekretaris Desa Ciwuni', 'role' => 'sekretaris_desa'],
            ['email' => 'kasi@ciwuni.test', 'name' => 'Kasi Pemerintahan Ciwuni', 'role' => 'kasi_kaur'],
            ['email' => 'kadus@ciwuni.test', 'name' => 'Kepala Dusun Ciwuni', 'role' => 'kepala_dusun'],
            ['email' => 'operator@ciwuni.test', 'name' => 'Operator Desa Ciwuni', 'role' => 'operator_desa'],
            ['email' => 'konten@ciwuni.test', 'name' => 'Admin Konten Ciwuni', 'role' => 'admin_konten'],
            ['email' => 'bumdes@ciwuni.test', 'name' => 'Admin BUMDes Ciwuni', 'role' => 'admin_bumdes'],
            ['email' => 'ppid@ciwuni.test', 'name' => 'Petugas PPID Ciwuni', 'role' => 'petugas_ppid'],
        ];

        foreach ($roleUsers as $entry) {
            $user = User::firstOrCreate(
                ['email' => $entry['email']],
                [
                    'village_id' => $village->id,
                    'name' => $entry['name'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );
            $user->syncRoles([$entry['role']]);
        }

        foreach (['Dusun I', 'Dusun II', 'Dusun III'] as $idx => $dusunName) {
            $dusun = Dusun::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'name' => $dusunName],
                [
                    'code' => 'DSN-'.str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'head_name' => null,
                    'description' => 'Wilayah administrasi '.$dusunName.' di '.$village->name.'.',
                    'sort_order' => $idx + 1,
                ]
            );

            $rw = Rw::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'dusun_id' => $dusun->id, 'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT)],
                ['head_name' => null]
            );

            for ($rtNum = 1; $rtNum <= 2; $rtNum++) {
                Rt::withoutGlobalScope('village')->firstOrCreate(
                    ['village_id' => $village->id, 'rw_id' => $rw->id, 'number' => str_pad((string) $rtNum, 2, '0', STR_PAD_LEFT)],
                    ['head_name' => null]
                );
            }
        }

        $officialSeed = [
            ['position' => 'Pimpinan Pemerintah Desa', 'position_group' => 'kepala_desa', 'name' => 'Kepala Desa', 'sort_order' => 1],
            ['position' => 'Koordinator Administrasi', 'position_group' => 'sekretaris', 'name' => 'Sekretaris Desa', 'sort_order' => 2],
            ['position' => 'Bidang Tata Pemerintahan', 'position_group' => 'kasi_kaur', 'name' => 'Kasi Pemerintahan', 'sort_order' => 3],
            ['position' => 'Bidang Pelayanan Masyarakat', 'position_group' => 'kasi_kaur', 'name' => 'Kasi Pelayanan', 'sort_order' => 4],
            ['position' => 'Pengelolaan Keuangan Desa', 'position_group' => 'kasi_kaur', 'name' => 'Kaur Keuangan', 'sort_order' => 5],
        ];

        foreach ($officialSeed as $item) {
            Official::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'name' => $item['name']],
                [
                    'position' => $item['position'],
                    'position_group' => $item['position_group'],
                    'term_period' => null,
                    'duties' => null,
                    'sort_order' => $item['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $institutions = [
            ['name' => 'Badan Permusyawaratan Desa', 'acronym' => 'BPD', 'type' => 'bpd', 'sort_order' => 1],
            ['name' => 'Lembaga Pemberdayaan Masyarakat Desa', 'acronym' => 'LPMD', 'type' => 'lpmd', 'sort_order' => 2],
            ['name' => 'Pemberdayaan Kesejahteraan Keluarga', 'acronym' => 'PKK', 'type' => 'pkk', 'sort_order' => 3],
            ['name' => 'Karang Taruna', 'acronym' => 'KT', 'type' => 'karang_taruna', 'sort_order' => 4],
        ];

        foreach ($institutions as $inst) {
            Institution::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'acronym' => $inst['acronym']],
                [
                    'name' => $inst['name'],
                    'type' => $inst['type'],
                    'head_name' => null,
                    'description' => 'Lembaga kemasyarakatan yang bermitra dengan Pemerintah '.$village->name.'.',
                    'is_active' => true,
                    'sort_order' => $inst['sort_order'],
                ]
            );
        }

        $author = User::where('email', 'kades@ciwuni.test')->first();

        $catPemerintahan = PostCategory::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'slug' => 'pemerintahan'],
            ['name' => 'Pemerintahan', 'description' => 'Informasi resmi kegiatan dan kebijakan pemerintah desa.']
        );

        $catKegiatan = PostCategory::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'slug' => 'kegiatan-warga'],
            ['name' => 'Kegiatan Warga', 'description' => 'Dokumentasi kegiatan masyarakat dan lembaga desa.']
        );

        $posts = [
            [
                'slug' => 'pembukaan-portal-resmi-ciwuni',
                'title' => 'Portal Informasi Desa Ciwuni Resmi Beroperasi',
                'category_id' => $catPemerintahan->id,
                'excerpt' => 'Pemerintah desa membuka kanal informasi digital untuk mempermudah akses profil, berita, pengumuman, dan jadwal kegiatan.',
                'content' => "Pemerintah Desa Ciwuni resmi mengoperasikan portal informasi publik terpadu sebagai pusat informasi pemerintahan dan kegiatan masyarakat.\n\nMelalui portal ini, warga dapat membaca profil dan pembagian wilayah dusun, mengetahui susunan perangkat desa, serta memantau pengumuman dan agenda kegiatan resmi secara berkala.",
                'is_featured' => true,
                'thumbnail_path' => 'defaults/news-portal.jpg',
                'days_ago' => 1,
            ],
            [
                'slug' => 'jadwal-pelayanan-kantor-ciwuni',
                'title' => 'Jadwal Pelayanan Kantor Desa Ciwuni',
                'category_id' => $catPemerintahan->id,
                'excerpt' => 'Pelayanan administrasi kantor desa dibuka Senin sampai Jumat pukul 08.00 hingga 15.00 WIB.',
                'content' => "Kantor Pemerintah Desa Ciwuni melayani keperluan administrasi warga setiap hari kerja Senin sampai Jumat pukul 08.00 hingga 15.00 WIB.\n\nMasyarakat diharapkan membawa dokumen persyaratan yang sesuai agar proses verifikasi dan pelayanan berjalan tertib.",
                'is_featured' => false,
                'thumbnail_path' => 'defaults/news-service.jpg',
                'days_ago' => 4,
            ],
            [
                'slug' => 'koordinasi-lembaga-desa-ciwuni',
                'title' => 'Rapat Koordinasi Lembaga Kemasyarakatan Desa',
                'category_id' => $catKegiatan->id,
                'excerpt' => 'Sinergi berkala antara pemerintah desa, BPD, LPMD, PKK, dan Karang Taruna untuk agenda kerja wilayah.',
                'content' => 'Pemerintah Desa Ciwuni bersama pengurus BPD, LPMD, PKK, dan Karang Taruna melaksanakan koordinasi rutin untuk menyelaraskan agenda kegiatan kemasyarakatan dan pelayanan lingkungan di setiap dusun.',
                'is_featured' => false,
                'thumbnail_path' => null,
                'days_ago' => 9,
            ],
        ];

        foreach ($posts as $post) {
            $thumbPath = $post['thumbnail_path'] && is_file(storage_path('app/public/'.$post['thumbnail_path']))
                ? $post['thumbnail_path']
                : null;

            Post::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'slug' => $post['slug']],
                [
                    'post_category_id' => $post['category_id'],
                    'author_id' => $author?->id,
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'content' => $post['content'],
                    'thumbnail_path' => $thumbPath,
                    'status' => 'published',
                    'is_featured' => $post['is_featured'],
                    'published_at' => now()->subDays($post['days_ago']),
                ]
            );
        }

        Announcement::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'slug' => 'informasi-pelayanan-administrasi-ciwuni'],
            [
                'author_id' => $author?->id,
                'title' => 'Pelayanan Administrasi Desa Ciwuni',
                'category' => 'pelayanan',
                'content' => 'Warga dapat mendatangi kantor desa pada jam kerja Senin sampai Jumat pukul 08.00 hingga 15.00 WIB dengan membawa dokumen persyaratan sesuai jenis layanan administrasi.',
                'is_pinned' => true,
                'status' => 'published',
                'published_at' => now()->subDays(2),
            ]
        );

        Event::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'slug' => 'rapat-koordinasi-perangkat-ciwuni'],
            [
                'author_id' => $author?->id,
                'title' => 'Rapat Koordinasi Perangkat Desa Ciwuni',
                'description' => 'Evaluasi mingguan pelayanan administrasi dan agenda kegiatan dusun.',
                'location' => 'Balai Desa Ciwuni',
                'person_in_charge' => 'Sekretaris Desa',
                'start_date' => now()->addDays(7)->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '11:30:00',
                'status' => 'upcoming',
            ]
        );

        $galleryAlbums = [
            [
                'slug' => 'kerja-bakti-lingkungan-ciwuni',
                'title' => 'Kerja Bakti & Gotong Royong Lingkungan',
                'category' => 'kegiatan',
                'description' => 'Dokumentasi ilustrasi kegiatan gotong royong kebersihan lingkungan dan penanaman bibit pohon di wilayah desa.',
                'cover_path' => 'defaults/gallery-gotong-royong.svg',
            ],
            [
                'slug' => 'peningkatan-jalan-drainase-ciwuni',
                'title' => 'Peningkatan Jalan & Drainase Lingkungan',
                'category' => 'pembangunan',
                'description' => 'Dokumentasi ilustrasi perawatan jalan lingkungan, saluran drainase, dan penerangan jalan desa.',
                'cover_path' => 'defaults/gallery-pembangunan.svg',
            ],
            [
                'slug' => 'musyawarah-lembaga-desa-ciwuni',
                'title' => 'Musyawarah & Koordinasi Lembaga Desa',
                'category' => 'pemerintahan',
                'description' => 'Dokumentasi ilustrasi rapat koordinasi pemerintah desa bersama lembaga kemasyarakatan.',
                'cover_path' => 'defaults/gallery-musyawarah.svg',
            ],
            [
                'slug' => 'layanan-posyandu-desa-ciwuni',
                'title' => 'Kegiatan Posyandu & Kesehatan Warga',
                'category' => 'kegiatan',
                'description' => 'Dokumentasi ilustrasi pelaksanaan kegiatan Posyandu balita dan ibu hamil di balai dusun.',
                'cover_path' => 'defaults/gallery-posyandu.svg',
            ],
        ];

        foreach ($galleryAlbums as $album) {
            $coverPath = is_file(storage_path('app/public/'.$album['cover_path'])) ? $album['cover_path'] : null;

            $gallery = Gallery::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'slug' => $album['slug']],
                [
                    'title' => $album['title'],
                    'category' => $album['category'],
                    'description' => $album['description'],
                    'cover_path' => $coverPath,
                    'is_published' => true,
                ]
            );

            if ($coverPath) {
                $gallery->items()->firstOrCreate(
                    ['village_id' => $village->id, 'sort_order' => 1],
                    [
                        'media_type' => 'photo',
                        'file_path' => $coverPath,
                        'caption' => 'Ilustrasi sementara. Ganti dengan foto asli melalui Admin Galeri.',
                    ]
                );
            }
        }

        Page::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'slug' => 'maklumat-pelayanan'],
            [
                'title' => 'Maklumat Pelayanan',
                'content' => "Pemerintah Desa Ciwuni berkomitmen menyelenggarakan pelayanan administrasi sesuai standar operasional prosedur yang berlaku.\n\nApabila pelayanan yang diberikan tidak sesuai ketentuan, masyarakat dapat menyampaikan laporan secara langsung melalui kantor desa pada jam kerja.",
                'meta_title' => 'Maklumat Pelayanan - Desa Ciwuni',
                'meta_description' => 'Maklumat pelayanan resmi Desa Ciwuni.',
                'is_published' => true,
                'show_in_menu' => true,
                'sort_order' => 1,
            ]
        );

        $this->call(PhaseTwoSeeder::class);
        $this->call(PhaseThreeSeeder::class);
        $this->call(PhaseFourSeeder::class);
        $this->call(PhaseFiveSeeder::class);
    }
}
