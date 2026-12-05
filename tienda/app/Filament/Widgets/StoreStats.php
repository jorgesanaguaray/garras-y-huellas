<?php

namespace App\Filament\Widgets;

use App\Filament\Support\PanelTools;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;
    protected static ?int $sort = 1;

    public static function canView(): bool { return PanelTools::isAdministrator(); }

    protected function getStats(): array
    {
        $orders = Order::query()->whereNotNull('user_id')->where('status', '!=', 'cancelled');
        return [
            Stat::make('Pedidos activos', (clone $orders)->count())->description('Pedidos actuales sin cancelar')->color('primary'),
            Stat::make('Importe de pedidos', Money::format((int) (clone $orders)->sum('total_cents')))->description('Compras con pago simulado')->color('primary'),
            Stat::make('Productos con stock bajo', Product::query()->where('is_active', true)->whereColumn('stock', '<=', 'low_stock_threshold')->count())->description('Revisa las existencias disponibles')->color('warning'),
            Stat::make('Clientes registrados', User::query()->where('role', 'customer')->count())->description('Cuentas de clientes de la tienda'),
            Stat::make('Correo electrónico', config('shop.mail_enabled') ? 'Activado' : 'Desactivado')
                ->description(config('shop.mail_enabled') ? 'Consulta los envíos en Notificaciones' : 'El envío está desactivado temporalmente')->color('gray'),
        ];
    }
}
