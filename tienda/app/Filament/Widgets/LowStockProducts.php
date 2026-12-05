<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Filament\Support\PanelTools;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockProducts extends TableWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 3;

    public static function canView(): bool { return PanelTools::isAdministrator(); }

    public function table(Table $table): Table
    {
        return $table->heading('Productos que necesitan reposición')->query(Product::query()->where('is_active', true)->whereColumn('stock', '<=', 'low_stock_threshold')->orderBy('stock')->limit(8))->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Producto'),
                TextColumn::make('sku')->label('Código'),
                TextColumn::make('stock')->label('Unidades disponibles')->badge()->color('warning'),
                TextColumn::make('low_stock_threshold')->label('Nivel de aviso'),
            ])->headerActions([Action::make('products')->label('Gestionar productos')->url(fn (): string => ProductResource::getUrl())])
            ->emptyStateHeading('Las existencias están al día')->emptyStateDescription('No hay productos activos por debajo del nivel de aviso.');
    }
}
