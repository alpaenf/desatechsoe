<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class LibraryBook extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'title',
        'author',
        'category',
        'publisher',
        'published_year',
        'shelf_location',
        'stock_total',
        'stock_available',
        'description',
        'ebook_path',
        'is_published',
    ];

    protected $casts = [
        'published_year' => 'integer',
        'stock_total' => 'integer',
        'stock_available' => 'integer',
        'is_published' => 'boolean',
    ];

    protected $appends = ['ebook_url'];

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class);
    }

    public function getEbookUrlAttribute(): ?string
    {
        return $this->ebook_path ? Storage::disk('public')->url($this->ebook_path) : null;
    }
}
