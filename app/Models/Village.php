<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Village extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'code',
        'district',
        'regency',
        'province',
        'address',
        'postal_code',
        'phone',
        'whatsapp_number',
        'email',
        'logo_path',
        'banner_path',
        'office_lat',
        'office_lng',
        'tagline',
        'primary_color',
        'service_hours',
        'website_title',
        'meta_description',
        'instagram_url',
        'facebook_url',
        'youtube_url',
        'welcome_title',
        'welcome_message',
        'village_head_name',
        'village_head_photo_path',
        'history',
        'origin_story',
        'vision',
        'mission',
        'geographic_info',
        'demographic_summary',
        'area_size_ha',
        'north_boundary',
        'south_boundary',
        'east_boundary',
        'west_boundary',
        'social_condition',
        'economic_condition',
        'education_condition',
        'natural_resources',
        'human_resources',
        'is_active',
    ];

    protected $appends = [
        'logo_url',
        'banner_url',
        'village_head_photo_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'office_lat' => 'decimal:7',
            'office_lng' => 'decimal:7',
            'area_size_ha' => 'decimal:2',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    public function getVillageHeadPhotoUrlAttribute(): ?string
    {
        return $this->village_head_photo_path ? Storage::disk('public')->url($this->village_head_photo_path) : null;
    }

    public function domains(): HasMany
    {
        return $this->hasMany(VillageDomain::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(VillageSetting::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function dusuns(): HasMany
    {
        return $this->hasMany(Dusun::class);
    }

    public function rws(): HasMany
    {
        return $this->hasMany(Rw::class);
    }

    public function rts(): HasMany
    {
        return $this->hasMany(Rt::class);
    }

    public function officials(): HasMany
    {
        return $this->hasMany(Official::class);
    }

    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }

    public function postCategories(): HasMany
    {
        return $this->hasMany(PostCategory::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
