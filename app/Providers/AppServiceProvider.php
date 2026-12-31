<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext);
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            if ($user->isPlatformSuperAdmin()) {
                return true;
            }

            return null;
        });

        Event::listen(Login::class, function (Login $event) {
            if (! $event->user instanceof User) {
                return;
            }

            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

            app(AuditLogger::class)->log(
                action: 'auth.login',
                description: $event->user->name.' masuk ke sistem DesaOne.',
                auditable: $event->user,
                villageId: $event->user->village_id,
                userId: $event->user->id,
            );
        });

        Event::listen(Logout::class, function (Logout $event) {
            if (! $event->user instanceof User) {
                return;
            }

            app(AuditLogger::class)->log(
                action: 'auth.logout',
                description: $event->user->name.' keluar dari sistem DesaOne.',
                auditable: $event->user,
                villageId: $event->user->village_id,
                userId: $event->user->id,
            );
        });
    }
}
