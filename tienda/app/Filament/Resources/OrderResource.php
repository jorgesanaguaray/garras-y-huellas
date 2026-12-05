<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Filament\Support\PanelTools;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends AdminResource
{
    protected static ?string $model = Order::class;
    protected static ?string $slug = 'pedidos';
    protected static ?string $modelLabel = 'pedido';
    protected static ?string $pluralModelLabel = 'Pedidos';
    protected static string|\UnitEnum|null $navigationGroup = 'Ventas y clientes';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';
    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información del pedido')->schema([
                TextEntry::make('number')->label('Número de pedido')->copyable(),
                TextEntry::make('status')->label('Estado')->badge()->formatStateUsing(fn ($state): string => PanelTools::orderStatuses()[$state] ?? $state),
                TextEntry::make('created_at')->label('Fecha de registro')->dateTime('d/m/Y H:i'),
                TextEntry::make('payment_status')->label('Pago')->formatStateUsing(fn (): string => 'Tarjeta de prueba · pago simulado'),
                TextEntry::make('payment_last_four')->label('Terminación de tarjeta')->placeholder('No disponible'),
                TextEntry::make('notes')->label('Observaciones')->placeholder('Sin observaciones')->columnSpanFull(),
            ])->columns(2),
            Section::make('Cliente y entrega')->schema([
                TextEntry::make('customer_name')->label('Nombre'),
                TextEntry::make('customer_email')->label('Correo'),
                TextEntry::make('customer_phone')->label('Teléfono'),
                TextEntry::make('shipping_address')->label('Dirección de entrega')->placeholder('Retiro en tienda'),
            ])->columns(2),
            Section::make('Productos e importes')->schema([
                RepeatableEntry::make('items')->label('Detalle')->schema([
                    TextEntry::make('product_name')->label('Producto'),
                    TextEntry::make('quantity')->label('Cantidad'),
                    TextEntry::make('unit_price_cents')->label('Precio unitario')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                    TextEntry::make('line_total_cents')->label('Importe')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                ])->columns(4)->columnSpanFull(),
                TextEntry::make('subtotal_cents')->label('Subtotal')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                TextEntry::make('shipping_cents')->label('Envío')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                TextEntry::make('total_cents')->label('Total USD')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
            ])->columns(3),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number')->label('Pedido')->searchable()->copyable(),
            TextColumn::make('customer_name')->label('Cliente')->searchable()->description(fn (Order $record): string => $record->customer_email),
            TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn ($state): string => Money::format((int) $state))->sortable(),
            TextColumn::make('status')->label('Estado')->badge()->formatStateUsing(fn ($state): string => PanelTools::orderStatuses()[$state] ?? $state)
                ->color(fn ($state): string => match ($state) { 'cancelled' => 'danger', 'delivered' => 'success', default => 'warning' }),
            TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('origin')->label('Origen')->getStateUsing(fn (Order $record): string => $record->user_id ? 'Tienda actual' : 'Histórico anterior')->badge()->color('gray'),
        ])->filters([
            SelectFilter::make('status')->label('Estado')->options(PanelTools::orderStatuses()),
            SelectFilter::make('origin')->label('Origen')->options(['current' => 'Tienda actual', 'legacy' => 'Histórico anterior'])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'current' => $query->whereNotNull('user_id'), 'legacy' => $query->whereNull('user_id'), default => $query,
                }),
            Filter::make('dates')->label('Fecha')->schema([
                DatePicker::make('from')->label('Desde'),
                DatePicker::make('until')->label('Hasta'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date))),
        ])->recordActions([
            ViewAction::make()->label('Ver detalle'),
            Action::make('change_status')->label('Cambiar estado')->icon('heroicon-o-arrow-path')
                ->authorize(fn (): bool => PanelTools::isAdministrator())
                ->visible(fn (Order $record): bool => $record->user_id !== null && ! in_array($record->status, ['cancelled', 'delivered'], true))
                ->schema([
                    Select::make('status')->label('Nuevo estado')->required()->options(fn (Order $record): array => match ($record->status) {
                        'confirmed' => ['preparing' => 'En preparación', 'cancelled' => 'Cancelar y devolver existencias'],
                        'preparing' => ['shipped' => 'Enviado', 'cancelled' => 'Cancelar y devolver existencias'],
                        'shipped' => ['delivered' => 'Entregado'],
                        default => [],
                    }),
                ])->requiresConfirmation()->modalDescription('Al cancelar un pedido se devolverán sus unidades al inventario una sola vez.')
                ->action(function (Order $record, array $data): void {
                    abort_unless(PanelTools::isAdministrator() && $record->user_id !== null, 403);
                    app(OrderService::class)->transition($record, $data['status'], auth()->user());
                    Notification::make()->title('Estado del pedido actualizado')->success()->send();
                }),
        ])->defaultSort('created_at', 'desc')->emptyStateHeading('Todavía no hay pedidos');
    }

    public static function exportFields(): array
    {
        return ['Pedido' => 'number', 'Cliente' => 'customer_name', 'Correo' => 'customer_email', 'Teléfono' => 'customer_phone', 'Total USD' => 'total_cents', 'Estado' => 'status_label', 'Fecha' => 'created_at'];
    }
    public static function getPages(): array { return ['index' => ManageOrders::route('/')]; }
}
