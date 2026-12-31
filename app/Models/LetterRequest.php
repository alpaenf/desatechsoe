<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class LetterRequest extends Model
{
    use BelongsToVillage, HasFactory, SoftDeletes;

    protected $fillable = [
        'village_id',
        'letter_type_id',
        'resident_id',
        'user_id',
        'ticket_number',
        'letter_number',
        'applicant_name',
        'applicant_nik',
        'applicant_phone',
        'applicant_birth_place',
        'applicant_birth_date',
        'applicant_gender',
        'applicant_occupation',
        'applicant_address',
        'purpose',
        'additional_notes',
        'status',
        'staff_notes',
        'verification_code',
        'processed_by',
        'approved_by',
        'approved_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'applicant_birth_date' => 'date',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LetterRequestDocument::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LetterRequestLog::class)->orderByDesc('created_at');
    }

    public function archive(): HasOne
    {
        return $this->hasOne(LetterArchive::class);
    }
}
