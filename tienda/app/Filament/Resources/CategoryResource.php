<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages\ManageCategories;
use App\Filament\Support\PanelTools;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CategoryResource extends AdminResource
{
    protected static ?string $model = Category::class;
    protected static ?string $slug = 'categorias';
    protected static ?string $modelLabel = 'categoría';
    protected static ?string $pluralModelLabel = 'Categorías';
    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo e inventario';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?int $navigationSort = 2;
    protected static bool $allowCreate = true;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['name', 'slug', 'catalog_id', 'description', 'is_active'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre de la categoría')->required()->maxLength(120)->unique(ignoreRecord: true),
            Select::make('catalog_id')->label('Catálogo')->relationship('catalog', 'name')->searchable()->preload(),
            Textarea::make('description')->label('Descripción')->rows(3)->maxLength(1500)->columnSpanFull(),
            Toggle::make('is_active')->label('Visible en la tienda')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Categoría')->searchable()->sortable(),
            TextColumn::make('catalog.name')->label('Catálogo')->placeholder('Sin catálogo')->sortable(),
            TextColumn::make('description')->label('Descripción')->limit(60)->wrap(),
            IconColumn::make('is_active')->label('Visible')->boolean(),
        ])->filters([
            SelectFilter::make('catalog')->label('Catálogo')->relationship('catalog', 'name'),
            TernaryFilter::make('is_active')->label('Visibilidad'),
        ])->recordActions([static::editAction()])->defaultSort('name')
          ->emptyStateHeading('Todavía no hay categorías');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        $data['slug'] = $record?->slug ?? PanelTools::uniqueSlug(Category::class, $data['name']);
        return parent::saveRecord($record, $data);
    }

    public static function exportFields(): array { return ['Categoría' => 'name', 'Catálogo' => 'catalog.name', 'Visible' => 'is_active']; }
    public static function getPages(): array { return ['index' => ManageCategories::route('/')]; }
}
