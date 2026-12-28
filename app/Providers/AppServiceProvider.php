<?php

namespace App\Providers;

use App\Modules\AdministrationAudit\Events\AdminActionOccurred;
use App\Modules\AdministrationAudit\Listeners\RecordAdminAuditLog;
use App\Modules\IdentityAccess\Adapters\TeluSsoAdapter;
use App\Modules\IdentityAccess\Contracts\SsoAuthContract;
use App\Modules\ItemCatalog\Contracts\ItemCatalogReadContract;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use App\Modules\ReviewReputation\Contracts\ReviewReputationServiceContract;
use App\Modules\ReviewReputation\Services\ReviewReputationService;
use App\Modules\UserProfile\Contracts\UserProfileServiceContract;
use App\Modules\UserProfile\Services\UserProfileService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services and Modular Monolith contract bindings.
     */
    public function register(): void
    {
        $this->app->bind(SsoAuthContract::class, TeluSsoAdapter::class);
        $this->app->bind(ItemCatalogReadContract::class, ItemCatalogService::class);
        $this->app->bind(UserProfileServiceContract::class, UserProfileService::class);
        $this->app->bind(ReviewReputationServiceContract::class, ReviewReputationService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Security (Prioritas 5): rate limit, percobaan login maksimal 5 kali per menit
        RateLimiter::for('login', function (Request $request): Limit {
            $email = (string) $request->input('email', 'guest');

            return Limit::perMinute(5)
                ->by(strtolower($email) . '|' . $request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Terlalu banyak percobaan login. Silakan tunggu 1 menit sebelum mencoba kembali.',
                    ], 429);
                });
        });

        // Auditability (Prioritas 3): pencatatan audit (rekam jejak) berbasis event yang terpisah (decoupled)
        Event::listen(AdminActionOccurred::class, RecordAdminAuditLog::class);
    }
}
