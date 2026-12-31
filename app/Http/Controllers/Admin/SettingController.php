<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function edit(TenantContext $tenantContext): Response
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);
        $this->authorize('view', $village);

        return Inertia::render('Admin/Settings/Edit', [
            'village' => $village,
        ]);
    }

    public function update(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $village = $tenantContext->village();
        abort_if(! $village, 404);
        $this->authorize('update', $village);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:32', Rule::unique('villages', 'code')->ignore($village->id)],
            'district' => ['required', 'string', 'max:120'],
            'regency' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:32'],
            'whatsapp_number' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'service_hours' => ['nullable', 'string', 'max:200'],
            'website_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'office_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'office_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'welcome_title' => ['nullable', 'string', 'max:150'],
            'welcome_message' => ['nullable', 'string', 'max:2000'],
            'village_head_name' => ['nullable', 'string', 'max:150'],
            'history' => ['nullable', 'string'],
            'origin_story' => ['nullable', 'string'],
            'vision' => ['nullable', 'string', 'max:1000'],
            'mission' => ['nullable', 'string'],
            'geographic_info' => ['nullable', 'string'],
            'demographic_summary' => ['nullable', 'string'],
            'area_size_ha' => ['nullable', 'numeric', 'min:0'],
            'north_boundary' => ['nullable', 'string', 'max:255'],
            'south_boundary' => ['nullable', 'string', 'max:255'],
            'east_boundary' => ['nullable', 'string', 'max:255'],
            'west_boundary' => ['nullable', 'string', 'max:255'],
            'social_condition' => ['nullable', 'string'],
            'economic_condition' => ['nullable', 'string'],
            'education_condition' => ['nullable', 'string'],
            'natural_resources' => ['nullable', 'string'],
            'human_resources' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'village_head_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $old = $village->only(['name', 'district', 'regency', 'phone', 'email', 'tagline', 'welcome_title']);

        $fileFields = [
            'logo' => 'logo_path',
            'banner' => 'banner_path',
            'village_head_photo' => 'village_head_photo_path',
        ];

        foreach ($fileFields as $input => $column) {
            if ($request->hasFile($input)) {
                if ($village->{$column}) {
                    Storage::disk('public')->delete($village->{$column});
                }
                $validated[$column] = $request->file($input)->store("villages/{$village->id}/branding", 'public');
            }
            unset($validated[$input]);
        }

        $village->update($validated);

        $this->auditLogger->log(
            action: 'settings.updated',
            description: 'Memperbarui profil dan pengaturan '.$village->name,
            auditable: $village,
            oldValues: $old,
            newValues: $village->only(['name', 'district', 'regency', 'phone', 'email', 'tagline', 'welcome_title']),
        );

        return back()->with('success', 'Pengaturan dan profil desa berhasil disimpan.');
    }
}
