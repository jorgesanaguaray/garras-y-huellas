<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryMovementResource\Pages\ManageInventoryMovements;
use App\Filament\Support\PanelTools;
use App\Models\InventoryMovement;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryMovementResource extends AdminResource
{
    protected static ?string $model = InventoryMovement::class;
    protected static ?string $slug = 'movimientos-inventario';
    protected static ?string $modelLabel = 'movimiento';
    protected static ?string $pluralModelLabel = 'Movimientos de inventario';
    protected static string|\UnitEnum|null $navigationGroup = 'Productos e inventario';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static ?int $navigationSort = 4;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('product.name')->label('Producto'),
            TextEntry::make('type')->label('Tipo')->formatStateUsing(fn ($state): string => PanelTools::stockTypes()[$state] ?? $state),
            TextEntry::make('before_stock')->label('Existencias anteriores'),
            TextEntry::make('quantity')->label('Cambio de unidades'),
            TextEntry::make('after_stock')->label('Existencias finales'),
            TextEntry::make('user.name')->label('Responsable')->placeholder('Sistema'),
            TextEntry::make('order.number')->label('Pedido relacionado')->placeholder('No corresponde'),
            TextEntry::make('created_at')->label('Fecha y hora')->dateTime('d/m/Y H:i'),
            TextEntry::make('reason')->label('Motivo')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('product.name')->label('Producto')->searchable(),
            TextColumn::make('type')->label('Tipo')->badge()->formatStateUsing(fn ($state): string => PanelTools::stockTypes()[$state] ?? $state),
            TextColumn::make('before_stock')->label('Antes'),
            TextColumn::make('quantity')->label('Cambio')->badge()->color(fn ($state): string => $state < 0 ? 'danger' : 'success'),
            TextColumn::make('after_stock')->label('Después'),
            TextColumn::make('reason')->label('Motivo')->wrap()->limit(75),
            TextColumn::make('user.name')->label('Responsable')->placeholder('Sistema'),
            TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([
            SelectFilter::make('type')->label('Tipo')->options(PanelTools::stockTypes()),
            SelectFilter::make('product')->label('Producto')->relationship('product', 'name')->searchable(),
        ])->recordActions([ViewAction::make()->label('Ver movimiento')])->defaultSort('id', 'desc')
          ->emptyStateHeading('Los movimientos aparecerán aquí')
          ->emptyStateDescription('Se registran entradas, compras, cancelaciones y ajustes de existencias.');
    }

    public static function exportFields(): array
    {
        return ['Fecha' => 'created_at', 'Producto' => 'product.name', 'Tipo' => 'type', 'Antes' => 'before_stock', 'Cambio' => 'quantity', 'Después' => 'after_stock', 'Motivo' => 'reason', 'Responsable' => 'user.name', 'Pedido' => 'order.number'];
    }
    public static function getPages(): array { return ['index' => ManageInventoryMovements::route('/')]; }
}
