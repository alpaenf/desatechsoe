<?php

namespace Database\Seeders;

use App\Models\LetterType;
use App\Models\Village;
use Illuminate\Database\Seeder;

class PhaseTwoSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::first();
        if (! $village) {
            return;
        }

        $letterTypes = [
            [
                'slug' => 'surat-keterangan-domisili',
                'name' => 'Surat Keterangan Domisili',
                'category' => 'keterangan',
                'code' => '470',
                'number_format' => '{code}/{seq}/SKD/{month_roman}/{year}',
                'description' => 'Surat keterangan yang menyatakan tempat tinggal penduduk di wilayah desa.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pengantar RT/RW",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan dengan sebenarnya bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nJenis Kelamin : {{jenis_kelamin}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nAdalah benar warga yang berdomisili di wilayah {{nama_desa}}.\n\nSurat keterangan ini dibuat untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.",
                'estimated_days' => 1,
                'requires_kades_approval' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'surat-keterangan-usaha',
                'name' => 'Surat Keterangan Usaha',
                'category' => 'keterangan',
                'code' => '510',
                'number_format' => '{code}/{seq}/SKU/{month_roman}/{year}',
                'description' => 'Surat keterangan kepemilikan dan keberadaan usaha di wilayah desa.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pengantar RT/RW\nFoto lokasi usaha (opsional)",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nBerdasarkan pengamatan dan laporan pengurus setempat, yang bersangkutan benar memiliki dan menjalankan kegiatan usaha di wilayah {{nama_desa}}.\n\nSurat keterangan ini dipergunakan untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk digunakan sebagaimana mestinya.",
                'estimated_days' => 2,
                'requires_kades_approval' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'surat-keterangan-tidak-mampu',
                'name' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'category' => 'keterangan',
                'code' => '460',
                'number_format' => '{code}/{seq}/SKTM/{month_roman}/{year}',
                'description' => 'Surat keterangan kondisi ekonomi keluarga untuk keperluan pendidikan, kesehatan, atau bantuan.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pengantar RT/RW",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan dengan sebenarnya bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nJenis Kelamin : {{jenis_kelamin}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nYang bersangkutan adalah warga {{nama_desa}} yang termasuk keluarga kurang mampu berdasarkan keterangan pengurus RT/RW setempat.\n\nSurat keterangan ini dibuat untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.",
                'estimated_days' => 2,
                'requires_kades_approval' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'surat-pengantar-skck',
                'name' => 'Pengantar SKCK',
                'category' => 'pengantar',
                'code' => '331',
                'number_format' => '{code}/{seq}/SKCK/{month_roman}/{year}',
                'description' => 'Surat pengantar dari pemerintah desa untuk pengurusan SKCK di kepolisian.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pengantar RT/RW",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nJenis Kelamin : {{jenis_kelamin}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nSepanjang pengetahuan kami, yang bersangkutan berkelakuan baik di lingkungan masyarakat dan sedang memerlukan surat pengantar SKCK untuk keperluan: {{keperluan}}.\n\nDemikian surat pengantar ini dibuat untuk dipergunakan sebagaimana mestinya.",
                'estimated_days' => 1,
                'requires_kades_approval' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'surat-keterangan-belum-menikah',
                'name' => 'Surat Keterangan Belum Menikah',
                'category' => 'keterangan',
                'code' => '474',
                'number_format' => '{code}/{seq}/SKBM/{month_roman}/{year}',
                'description' => 'Surat keterangan status belum pernah menikah.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pengantar RT/RW",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan dengan sebenarnya bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nJenis Kelamin : {{jenis_kelamin}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nBerdasarkan keterangan yang bersangkutan dan pengurus setempat, hingga surat ini diterbitkan yang bersangkutan berstatus belum menikah.\n\nSurat ini dibuat untuk keperluan: {{keperluan}}.",
                'estimated_days' => 2,
                'requires_kades_approval' => true,
                'sort_order' => 5,
            ],
            [
                'slug' => 'surat-keterangan-penghasilan',
                'name' => 'Surat Keterangan Penghasilan',
                'category' => 'keterangan',
                'code' => '470',
                'number_format' => '{code}/{seq}/SKP/{month_roman}/{year}',
                'description' => 'Surat keterangan penghasilan tidak tetap untuk administrasi pendidikan atau perbankan.',
                'requirements' => "Fotokopi KTP\nFotokopi Kartu Keluarga\nSurat pernyataan penghasilan",
                'template_body' => "Yang bertanda tangan di bawah ini Kepala {{nama_desa}}, Kecamatan {{kecamatan}}, {{kabupaten}}, menerangkan bahwa:\n\nNama Lengkap : {{nama}}\nNIK : {{nik}}\nTempat, Tanggal Lahir : {{tempat_tanggal_lahir}}\nPekerjaan : {{pekerjaan}}\nAlamat : {{alamat}}\n\nSurat keterangan penghasilan ini diterbitkan berdasarkan keterangan pemohon untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.",
                'estimated_days' => 2,
                'requires_kades_approval' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($letterTypes as $type) {
            LetterType::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'slug' => $type['slug']],
                [
                    ...$type,
                    'is_active' => true,
                ]
            );
        }
    }
}
