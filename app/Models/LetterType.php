<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LetterType extends Model
{
    use BelongsToVillage, HasFactory, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'slug',
        'category',
        'code',
        'number_format',
        'description',
        'requirements',
        'template_body',
        'signer_title',
        'signer_name',
        'signature_image_path',
        'is_html',
        'estimated_days',
        'requires_kades_approval',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['signature_url'];

    protected function casts(): array
    {
        return [
            'requires_kades_approval' => 'boolean',
            'is_active' => 'boolean',
            'is_html' => 'boolean',
            'estimated_days' => 'integer',
        ];
    }

    public function getSignatureUrlAttribute(): ?string
    {
        return $this->signature_image_path
            ? route('admin.letter-types.signature', $this->id)
            : null;
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }
}
