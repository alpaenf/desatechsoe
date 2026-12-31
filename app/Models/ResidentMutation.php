<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentMutation extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'resident_id',
        'registration_number',
        'mutation_type',
        'event_date',
        'resident_name_snapshot',
        'resident_nik_snapshot',
        'notes',
        'document_path',
        'verification_status',
        'recorded_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
