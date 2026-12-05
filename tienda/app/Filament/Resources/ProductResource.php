<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages\ManageProducts;
use App\Filament\Support\PanelTools;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\InventoryService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ProductResource extends AdminResource
{
    protected static ?string $model = Product::class;
    protected static ?string $slug = 'productos';
    protected static ?string $modelLabel = 'producto';
    protected static ?string $pluralModelLabel = 'Productos';
    protected static string|\UnitEnum|null $navigationGroup = 'Productos e inventario';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?int $navigationSort = 3;
    protected static bool $allowCreate = true;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['category_id', 'name', 'sku', 'description', 'price_cents', 'tax_rate_bps', 'low_stock_threshold', 'is_active', 'image_path', 'slug'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre del producto')->required()->maxLength(160),
            Select::make('category_id')->label('Categoría')->relationship('category', 'name')->searchable()->preload()->required(),
            TextInput::make('sku')->label('Código del producto')->helperText('Un código diferente para cada producto.')->required()->maxLength(60)->unique(ignoreRecord: true),
            TextInput::make('price')->label('Precio base sin IVA')->prefix('$')->suffix('USD')->required()
                ->regex('/^[0-9]{1,7}([.,][0-9]{1,2})?$/D')
                ->afterStateHydrated(fn (TextInput $component, ?Product $record) => $component->state($record ? PanelTools::decimal((int) $record->price_cents) : null)),
            Select::make('tax_rate_bps')->label('IVA de este producto')->options([0 => 'IVA 0%', 1300 => 'IVA 13%', 1500 => 'IVA 15%'])
                ->nullable()->in([0, 1300, 1500])->placeholder('Usar IVA general de la tienda')
                ->helperText('Si queda vacío, se usa el IVA general configurado en Mi tienda. Elige 0% únicamente cuando corresponda al producto.'),
            Textarea::make('description')->label('Descripción')->required()->rows(4)->maxLength(5000)->columnSpanFull(),
            TextInput::make('initial_stock')->label('Existencias iniciales')->integer()->minValue(0)->maxValue(1000000)->default(0)->required()->visible(fn (string $operation): bool => $operation === 'create'),
            TextInput::make('stock')->label('Existencias actuales')->disabled()->dehydrated(false)->visible(fn (string $operation): bool => $operation !== 'create')
                ->helperText('Usa la acción Ajustar existencias para registrar entradas o correcciones con su motivo.'),
            TextInput::make('low_stock_threshold')->label('Avisar cuando queden')->suffix('unidades')->integer()->minValue(0)->maxValue(1000000)->default(5)->required(),
            Placeholder::make('current_image')->label('Fotografía actual')->visible(fn (?Product $record): bool => $record !== null)
                ->content(fn (?Product $record): HtmlString => new HtmlString($record ? '<img src="' . e($record->imageUrl()) . '" alt="' . e($record->name) . '" style="max-width:180px;max-height:160px;object-fit:contain">' : '')),
            FileUpload::make('new_image')->label('Fotografía del producto')->disk('public')->directory('products')->visibility('private')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)->preventFilePathTampering()
                ->helperText('JPG, PNG o WebP, hasta 2 MB. Si no cargas otra, se conserva la fotografía actual.'),
            Toggle::make('is_active')->label('Disponible en la tienda')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('photo')->label('Foto')->getStateUsing(fn (Product $record): string => $record->imageUrl())->imageSize(56),
            TextColumn::make('name')->label('Producto')->searchable()->sortable()->description(fn (Product $record): string => $record->sku),
            TextColumn::make('category.name')->label('Categoría')->sortable(),
            TextColumn::make('price_cents')->label('Precio base sin IVA')->formatStateUsing(fn ($state): string => Money::format((int) $state))->sortable(),
            TextColumn::make('tax_rate_bps')->label('IVA')->getStateUsing(fn (Product $record): string => static::taxLabel($record)),
            TextColumn::make('stock')->label('Existencias')->sortable()->badge()
                ->color(fn (Product $record): string => $record->stock <= 0 ? 'danger' : ($record->stock <= $record->low_stock_threshold ? 'warning' : 'success')),
            IconColumn::make('is_active')->label('Disponible')->boolean(),
        ])->filters([
            SelectFilter::make('category')->label('Categoría')->relationship('category', 'name'),
            Filter::make('low_stock')->label('Existencias bajas')->query(fn (Builder $query): Builder => $query->whereColumn('stock', '<=', 'low_stock_threshold')),
            TernaryFilter::make('is_active')->label('Disponibilidad'),
        ])->recordActions([
            static::editAction(),
            Action::make('adjust_stock')->label('Ajustar existencias')->icon('heroicon-o-adjustments-horizontal')
                ->authorize(fn (): bool => PanelTools::isAdministrator())
                ->fillForm(fn (Product $record): array => ['new_stock' => $record->stock])
                ->schema([
                    TextInput::make('new_stock')->label('Cantidad final disponible')->integer()->minValue(0)->maxValue(1000000)->required(),
                    Textarea::make('reason')->label('Motivo del ajuste')->required()->minLength(5)->maxLength(250)->helperText('Por ejemplo: recepción de mercadería o corrección de conteo.'),
                ])
                ->action(function (Product $record, array $data): void {
                    abort_unless(PanelTools::isAdministrator(), 403);
                    app(InventoryService::class)->adjust($record, (int) $data['new_stock'], $data['reason'], auth()->user());
                    Notification::make()->title('Existencias actualizadas y movimiento registrado')->success()->send();
                }),
        ])->defaultSort('name')->emptyStateHeading('Agrega tu primer producto')
          ->emptyStateDescription('Puedes cargar fotografías, precios y existencias desde este panel.');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless(PanelTools::isAdministrator(), 403);
        abort_unless($record ? static::canEdit($record) : static::canCreate(), 403);
        if (array_key_exists('tax_rate_bps', $data)) {
            $value = $data['tax_rate_bps'];
            if ($value === '' || $value === null) $data['tax_rate_bps'] = null;
            elseif (! in_array($value, [0, '0', 1300, '1300', 1500, '1500'], true)) {
                throw ValidationException::withMessages(['tax_rate_bps' => 'Elige una tarifa de IVA disponible o la tarifa general de la tienda.']);
            } else $data['tax_rate_bps'] = (int) $value;
        }
        return DB::transaction(function () use ($record, $data): Product {
            $created = ! $record;
            $data['price_cents'] = PanelTools::priceToCents((string) $data['price']);
            if (! empty($data['new_image'])) $data['image_path'] = $data['new_image'];
            $data['slug'] = $record?->slug ?? PanelTools::uniqueSlug(Product::class, $data['name']);
            $record ??= new Product(['stock' => 0]);
            $record->fill(Arr::only($data, static::$editableFields));
            $record->save();
            if ($created && (int) ($data['initial_stock'] ?? 0) > 0) {
                app(InventoryService::class)->adjust($record, (int) $data['initial_stock'], 'Existencias iniciales del producto', auth()->user());
            }
            PanelTools::audit($created ? 'product.created' : 'product.updated', $record, $created ? 'Se agregó un producto al catálogo.' : 'Se actualizaron los datos del producto.');
            return $record->refresh();
        });
    }

    public static function exportFields(): array
    {
        return ['Producto' => 'name', 'Código' => 'sku', 'Categoría' => 'category.name', 'Precio base sin IVA USD' => 'price_cents', 'IVA' => 'tax_rate_label', 'Existencias' => 'stock', 'Disponible' => 'is_active'];
    }
    private static function taxLabel(Product $product): string
    {
        $rate = (int) ($product->tax_rate_bps ?? StoreSetting::current()->tax_rate_bps ?? 1500);
        return rtrim(rtrim(PanelTools::decimal($rate), '0'), '.') . '%' . ($product->tax_rate_bps === null ? ' · general' : '');
    }
    public static function getPages(): array { return ['index' => ManageProducts::route('/')]; }
}
