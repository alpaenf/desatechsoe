<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Models\Village;
use Illuminate\Database\Seeder;

class PhaseFiveSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::first();
        if (! $village) {
            return;
        }

        $templates = [
            [
                'event_key' => 'letter_submitted',
                'name' => 'Pengajuan Surat Diterima',
                'channel' => 'whatsapp',
                'body' => 'Permohonan surat Anda dengan tiket {ticket} telah diterima oleh {village}. Pantau status di portal resmi desa.',
            ],
            [
                'event_key' => 'letter_completed',
                'name' => 'Surat Selesai Diproses',
                'channel' => 'whatsapp',
                'body' => 'Permohonan surat tiket {ticket} telah selesai. Silakan mengambil dokumen di kantor {village} pada jam pelayanan.',
            ],
            [
                'event_key' => 'complaint_submitted',
                'name' => 'Laporan Pengaduan Diterima',
                'channel' => 'whatsapp',
                'body' => 'Laporan Anda dengan tiket {ticket} sudah tercatat dan akan segera diverifikasi oleh petugas {village}.',
            ],
            [
                'event_key' => 'complaint_resolved',
                'name' => 'Tindak Lanjut Pengaduan Selesai',
                'channel' => 'whatsapp',
                'body' => 'Laporan tiket {ticket} telah ditindaklanjuti. Silakan periksa tanggapan resmi melalui halaman pelacakan {village}.',
            ],
            [
                'event_key' => 'ppid_answered',
                'name' => 'Permohonan Informasi Dijawab',
                'channel' => 'email',
                'subject' => 'Tanggapan Permohonan Informasi PPID {ticket}',
                'body' => 'Permohonan informasi Anda dengan nomor tiket {ticket} telah ditanggapi oleh PPID {village}.',
            ],
        ];

        foreach ($templates as $tpl) {
            NotificationTemplate::withoutGlobalScope('village')->firstOrCreate(
                [
                    'village_id' => $village->id,
                    'event_key' => $tpl['event_key'],
                    'channel' => $tpl['channel'],
                ],
                [
                    'name' => $tpl['name'],
                    'subject' => $tpl['subject'] ?? null,
                    'body' => $tpl['body'],
                    'is_active' => true,
                ]
            );
        }
    }
}
