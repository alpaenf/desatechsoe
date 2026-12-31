<?php

namespace App\Http\Middleware;

use App\Models\Page;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $tenant = app(TenantContext::class)->village();
        $user = $request->user();

        $menuPages = [];
        if ($tenant) {
            $menuPages = Page::withoutGlobalScope('village')
                ->where('village_id', $tenant->id)
                ->where('is_published', true)
                ->where('show_in_menu', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(['id', 'title', 'slug'])
                ->toArray();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'village_id' => $user->village_id,
                    'is_super_admin' => $user->isPlatformSuperAdmin(),
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->isPlatformSuperAdmin()
                        ? ['*']
                        : $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
            ],
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'slug' => $tenant->slug,
                'name' => $tenant->name,
                'code' => $tenant->code,
                'district' => $tenant->district,
                'regency' => $tenant->regency,
                'province' => $tenant->province,
                'tagline' => $tenant->tagline,
                'address' => $tenant->address,
                'postal_code' => $tenant->postal_code,
                'phone' => $tenant->phone,
                'whatsapp_number' => $tenant->whatsapp_number,
                'email' => $tenant->email,
                'service_hours' => $tenant->service_hours,
                'primary_color' => $tenant->primary_color ?: '#2563EB',
                'logo_url' => $tenant->logo_url,
                'banner_url' => $tenant->banner_url,
                'website_title' => $tenant->website_title,
                'meta_description' => $tenant->meta_description,
                'instagram_url' => $tenant->instagram_url,
                'facebook_url' => $tenant->facebook_url,
                'youtube_url' => $tenant->youtube_url,
                'office_lat' => $tenant->office_lat,
                'office_lng' => $tenant->office_lng,
                'is_active' => $tenant->is_active,
            ] : null,
            'menuPages' => $menuPages,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'appUrl' => config('app.url'),
        ];
    }
}
