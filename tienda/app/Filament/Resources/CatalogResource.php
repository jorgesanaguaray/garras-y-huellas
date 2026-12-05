<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CatalogResource\Pages\ManageCatalogs;
use App\Filament\Support\PanelTools;
use App\Models\Catalog;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CatalogResource extends AdminResource
{
    protected static ?string $model = Catalog::class;
    protected static ?string $slug = 'catalogos';
    protected static ?string $modelLabel = 'catálogo';
    protected static ?string $pluralModelLabel = 'Catálogos';
    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo e inventario';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?int $navigationSort = 1;
    protected static bool $allowCreate = true;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['name', 'slug', 'description', 'is_active', 'sort_order'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre del catálogo')->required()->maxLength(120)->unique(ignoreRecord: true),
            TextInput::make('sort_order')->label('Orden de presentación')->integer()->minValue(0)->maxValue(9999)->default(0)->required(),
            Textarea::make('description')->label('Descripción')->rows(3)->maxLength(1500)->columnSpanFull(),
            Toggle::make('is_active')->label('Visible en la tienda')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Catálogo')->searchable()->sortable(),
            TextColumn::make('description')->label('Descripción')->limit(70)->wrap(),
            TextColumn::make('sort_order')->label('Orden')->sortable(),
            IconColumn::make('is_active')->label('Visible')->boolean(),
        ])->filters([TernaryFilter::make('is_active')->label('Visibilidad')])
            ->recordActions([static::editAction()])->defaultSort('sort_order')
            ->emptyStateHeading('Organiza tu tienda por catálogos')
            ->emptyStateDescription('Agrega un catálogo y después crea sus categorías.');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        if (! $record) $data['slug'] = PanelTools::uniqueSlug(Catalog::class, $data['name']);
        else $data['slug'] = $record->slug;
        return parent::saveRecord($record, $data);
    }

    public static function exportFields(): array
    {
        return ['Nombre' => 'name', 'Descripción' => 'description', 'Visible' => 'is_active'];
    }

    public static function getPages(): array { return ['index' => ManageCatalogs::route('/')]; }
}
