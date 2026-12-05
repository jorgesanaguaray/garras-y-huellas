<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StoreSettingResource\Pages\ManageStoreSettings;
use App\Models\StoreSetting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StoreSettingResource extends AdminResource
{
    protected static ?string $model = StoreSetting::class;
    protected static ?string $slug = 'mi-tienda';
    protected static ?string $modelLabel = 'configuración de la tienda';
    protected static ?string $pluralModelLabel = 'Mi tienda';
    protected static string|\UnitEnum|null $navigationGroup = 'Configuración y registros';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?int $navigationSort = 1;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['name', 'tagline', 'contact_email', 'phone', 'address', 'about', 'mission', 'vision', 'logo_path'];

    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->whereKey(1); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre de la tienda')->required()->maxLength(120),
            TextInput::make('tagline')->label('Frase de presentación')->maxLength(180),
            TextInput::make('contact_email')->label('Correo de contacto')->email()->maxLength(190),
            TextInput::make('phone')->label('Teléfono de contacto')->maxLength(30),
            Textarea::make('address')->label('Dirección y horario de atención')->maxLength(1500)->rows(2)->columnSpanFull(),
            Textarea::make('about')->label('Quiénes somos')->maxLength(6000)->rows(5)->columnSpanFull(),
            Textarea::make('mission')->label('Misión')->maxLength(3000)->rows(4),
            Textarea::make('vision')->label('Visión')->maxLength(3000)->rows(4),
            FileUpload::make('new_logo')->label('Logo de la tienda')->disk('public')->directory('store')->visibility('private')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)->preventFilePathTampering()
                ->helperText('JPG, PNG o WebP, hasta 2 MB. Deja este campo vacío para conservar el logo actual.'),
            Placeholder::make('email_status')->label('Envío de correos')
                ->content(fn (): string => config('shop.mail_enabled') ? 'Activado' : 'Desactivado. Las cuentas pueden usarse sin verificación por correo mientras esta función permanezca desactivada.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tienda'),
            TextColumn::make('contact_email')->label('Correo de contacto')->placeholder('Sin configurar'),
            TextColumn::make('phone')->label('Teléfono')->placeholder('Sin configurar'),
            TextColumn::make('currency')->label('Moneda'),
        ])->recordActions([static::editAction()->label('Editar mi tienda')])
          ->description('Personaliza los datos y la presentación que ven tus clientes. Los cambios se publican al guardar.')
          ->emptyStateHeading('Configuración de la tienda');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless($record?->id === 1, 403);
        if (! empty($data['new_logo'])) $data['logo_path'] = $data['new_logo'];
        return parent::saveRecord($record, $data);
    }

    public static function getPages(): array { return ['index' => ManageStoreSettings::route('/')]; }
}
