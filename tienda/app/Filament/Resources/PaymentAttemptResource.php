<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentAttemptResource\Pages\ManagePaymentAttempts;
use App\Models\PaymentAttempt;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentAttemptResource extends AdminResource
{
    protected static ?string $model = PaymentAttempt::class;
    protected static ?string $slug = 'pagos-de-prueba';
    protected static ?string $modelLabel = 'intento de pago';
    protected static ?string $pluralModelLabel = 'Pagos de prueba';
    protected static string|\UnitEnum|null $navigationGroup = 'Ventas y clientes';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('user.name')->label('Cliente')->placeholder('Registro anterior'),
            TextEntry::make('order.number')->label('Pedido')->placeholder('Sin pedido aprobado'),
            TextEntry::make('amount_cents')->label('Importe simulado')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
            TextEntry::make('status')->label('Resultado')->formatStateUsing(fn ($state): string => $state === 'approved' ? 'Aprobado' : 'Rechazado'),
            TextEntry::make('card_last_four')->label('Últimos cuatro dígitos'),
            TextEntry::make('reason')->label('Detalle del resultado'),
            TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('user.name')->label('Cliente')->searchable()->placeholder('Registro anterior'),
            TextColumn::make('order.number')->label('Pedido')->searchable()->placeholder('Sin pedido'),
            TextColumn::make('amount_cents')->label('Importe')->formatStateUsing(fn ($state): string => Money::format((int) $state)),
            TextColumn::make('card_last_four')->label('Terminación de tarjeta'),
            TextColumn::make('status')->label('Resultado')->badge()->color(fn ($state): string => $state === 'approved' ? 'success' : 'danger')
                ->formatStateUsing(fn ($state): string => $state === 'approved' ? 'Aprobado' : 'Rechazado'),
            TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([SelectFilter::make('status')->label('Resultado')->options(['approved' => 'Aprobado', 'declined' => 'Rechazado'])])
          ->recordActions([ViewAction::make()->label('Ver intento')])->defaultSort('created_at', 'desc')
          ->description('Todos los pagos de esta versión son simulados. No representan ingresos ni cargos bancarios.')
          ->emptyStateHeading('Todavía no se han realizado pagos de prueba');
    }

    public static function exportFields(): array { return ['Fecha' => 'created_at', 'Cliente' => 'user.name', 'Pedido' => 'order.number', 'Importe USD' => 'amount_cents', 'Resultado' => 'status', 'Terminación de tarjeta' => 'card_last_four']; }
    public static function getPages(): array { return ['index' => ManagePaymentAttempts::route('/')]; }
}
