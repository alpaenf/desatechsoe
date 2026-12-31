<?php

namespace App\Services;

use App\Models\LetterArchive;
use App\Models\LetterNumberSequence;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Village;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LetterService
{
    public function generateTicketNumber(int $villageId): string
    {
        $prefix = 'SRT-'.now()->format('Ymd').'-';
        $count = LetterRequest::withoutGlobalScope('village')
            ->withTrashed()
            ->where('village_id', $villageId)
            ->where('ticket_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    public function issueLetterNumber(LetterRequest $request): string
    {
        return DB::transaction(function () use ($request) {
            if ($request->letter_number) {
                return $request->letter_number;
            }

            $type = $request->letterType;
            $year = (int) now()->year;

            $sequence = LetterNumberSequence::withoutGlobalScope('village')
                ->where('village_id', $request->village_id)
                ->where('letter_type_id', $type->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = LetterNumberSequence::create([
                    'village_id' => $request->village_id,
                    'letter_type_id' => $type->id,
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $next = $sequence->last_number + 1;
            $sequence->update(['last_number' => $next]);

            $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

            $format = $type->number_format ?: '{code}/{seq}/{month_roman}/{year}';

            return str_replace(
                ['{code}', '{seq}', '{month_roman}', '{month}', '{year}'],
                [
                    $type->code,
                    str_pad((string) $next, 3, '0', STR_PAD_LEFT),
                    $romanMonths[(int) now()->month] ?? 'I',
                    str_pad((string) now()->month, 2, '0', STR_PAD_LEFT),
                    (string) $year,
                ],
                $format
            );
        });
    }

    public function renderTemplate(LetterType $type, LetterRequest $request, Village $village): string
    {
        $ttl = trim(
            ($request->applicant_birth_place ?? '').
            ($request->applicant_birth_date ? ', '.$request->applicant_birth_date->translatedFormat('d F Y') : '')
        );

        $genderLabel = match ($request->applicant_gender) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };

        $values = [
            '{{nama}}' => $request->applicant_name,
            '{{nik}}' => $request->applicant_nik,
            '{{tempat_tanggal_lahir}}' => $ttl ?: '-',
            '{{jenis_kelamin}}' => $genderLabel,
            '{{pekerjaan}}' => $request->applicant_occupation ?: '-',
            '{{alamat}}' => $request->applicant_address ?: '-',
            '{{keperluan}}' => $request->purpose,
            '{{nama_desa}}' => $village->name,
            '{{kecamatan}}' => $village->district,
            '{{kabupaten}}' => $village->regency,
            '{{tanggal_surat}}' => now()->translatedFormat('d F Y'),
            '{{nomor_surat}}' => $request->letter_number ?: '-',
        ];

        if ($type->is_html) {
            $values = array_map(fn (string $v) => e($v), $values);
        }

        return str_replace(array_keys($values), array_values($values), $type->template_body);
    }

    public function sanitizeTemplateHtml(string $html): string
    {
        $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><table><thead><tbody><tr><th><td><div><span><h2><h3><hr>';
        $clean = strip_tags($html, $allowed);

        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    public function archive(LetterRequest $request, Village $village, ?string $signedByName = null): LetterArchive
    {
        $existing = LetterArchive::withoutGlobalScope('village')
            ->where('letter_request_id', $request->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $verificationCode = $request->verification_code ?: strtoupper(Str::random(12));
        if (! $request->verification_code) {
            $request->update(['verification_code' => $verificationCode]);
        }

        $rendered = $this->renderTemplate($request->letterType, $request, $village);

        return LetterArchive::create([
            'village_id' => $request->village_id,
            'letter_request_id' => $request->id,
            'letter_type_id' => $request->letter_type_id,
            'letter_number' => $request->letter_number,
            'recipient_name' => $request->applicant_name,
            'subject' => $request->letterType->name.' - '.$request->purpose,
            'rendered_content' => $rendered,
            'issued_date' => now()->toDateString(),
            'signed_by_name' => $signedByName ?: ($village->village_head_name ?: 'Kepala '.$village->name),
            'verification_code' => $verificationCode,
        ]);
    }
}
