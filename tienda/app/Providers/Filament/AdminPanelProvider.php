<?php

namespace App\Providers\Filament;

use App\Filament\Middleware\EnsureAdministrator;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AdministratorResource;
use App\Filament\Resources\AuditEventResource;
use App\Filament\Resources\CatalogResource;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\EmailDeliveryResource;
use App\Filament\Resources\InventoryMovementResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\PaymentAttemptResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\StoreSettingResource;
use App\Filament\Widgets\LowStockProducts;
use App\Filament\Widgets\RecentOrders;
use App\Filament\Widgets\StoreStats;
use App\Models\StoreSetting;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->login()
            ->brandName(fn (): string => StoreSetting::current()->name . ' · Administración')
            ->favicon(asset('assets/favicon.svg'))
            ->colors(['primary' => Color::hex('#2d604b')])
            ->sidebarCollapsibleOnDesktop()
            ->resources([
                CatalogResource::class, CategoryResource::class, ProductResource::class, InventoryMovementResource::class,
                OrderResource::class, CustomerResource::class, PaymentAttemptResource::class,
                StoreSettingResource::class, EmailDeliveryResource::class, AuditEventResource::class, AdministratorResource::class,
            ])
            ->pages([Dashboard::class])
            ->widgets([StoreStats::class, RecentOrders::class, LowStockProducts::class])
            ->middleware([
                EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class,
                ShareErrorsFromSession::class, VerifyCsrfToken::class, SubstituteBindings::class,
                DisableBladeIconComponents::class, DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class, EnsureAdministrator::class], isPersistent: true);
    }
}
