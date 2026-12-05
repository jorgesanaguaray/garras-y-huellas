<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Filament\Support\PanelTools;
use App\Models\Order;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrders extends TableWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 2;

    public static function canView(): bool { return PanelTools::isAdministrator(); }

    public function table(Table $table): Table
    {
        return $table->heading('Pedidos recientes')->query(Order::query()->whereNotNull('user_id')->latest()->limit(8))->paginated(false)
            ->columns([
                TextColumn::make('number')->label('Pedido'),
                TextColumn::make('customer_name')->label('Cliente'),
                TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                TextColumn::make('status')->label('Estado')->badge()->formatStateUsing(fn ($state): string => PanelTools::orderStatuses()[$state] ?? $state),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ])->headerActions([Action::make('orders')->label('Ver todos los pedidos')->url(fn (): string => OrderResource::getUrl())])
            ->emptyStateHeading('Todavía no hay pedidos de clientes');
    }
}
