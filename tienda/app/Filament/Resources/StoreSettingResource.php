<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StoreSettingResource\Pages\ManageStoreSettings;
use App\Filament\Support\PanelTools;
use App\Models\StoreSetting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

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
    protected static array $editableFields = ['name', 'tagline', 'contact_email', 'phone', 'address', 'about', 'mission', 'vision', 'logo_path',
        'tax_rate_bps', 'pickup_enabled', 'local_delivery_enabled', 'national_delivery_enabled', 'local_shipping_cents',
        'national_shipping_cents', 'free_shipping_from_cents', 'local_delivery_estimate', 'national_delivery_estimate'];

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
            Section::make('Impuestos y precios')->description('Los precios de los productos se ingresan sin IVA. Cada producto puede usar la tarifa general o una tarifa propia.')
                ->schema([
                    TextInput::make('tax_rate')->label('IVA general de la tienda')->suffix('%')->required()->default('15.00')
                        ->regex('/^[0-9]{1,3}([.,][0-9]{1,2})?$/D')
                        ->rule(fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                            if (is_scalar($value) && preg_match('/^([0-9]{1,3})(?:[.,]([0-9]{1,2}))?$/D', trim((string) $value), $matches)
                                && ((int) $matches[1] > 100 || ((int) $matches[1] === 100 && (int) ($matches[2] ?? 0) > 0))) {
                                $fail('El porcentaje no puede superar el 100%.');
                            }
                        })
                        ->afterStateHydrated(fn (TextInput $component, ?StoreSetting $record) => $component->state(PanelTools::decimal((int) ($record?->tax_rate_bps ?? 1500))))
                        ->helperText('Porcentaje entre 0 y 100, con hasta dos decimales. La tarifa propia de un producto tiene prioridad.'),
                ])->columnSpanFull(),
            Section::make('Opciones de entrega')->description('Activa al menos una opción. El retiro es gratuito; las tarifas de envío son importes finales en USD.')
                ->schema([
                    Toggle::make('pickup_enabled')->label('Permitir retiro gratis en tienda')->default(true)->live()
                        ->rule(fn (Get $get): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                            if (! $value && ! $get('local_delivery_enabled') && ! $get('national_delivery_enabled')) {
                                $fail('Activa al menos una opción de entrega para que los clientes puedan comprar.');
                            }
                        }),
                    Toggle::make('local_delivery_enabled')->label('Permitir envío local')->default(true)->live(),
                    Toggle::make('national_delivery_enabled')->label('Permitir envío nacional')->default(true)->live(),
                    TextInput::make('local_shipping_price')->label('Tarifa final de envío local')->prefix('$')->suffix('USD')->required()->default('3.00')
                        ->regex('/^[0-9]{1,7}([.,][0-9]{1,2})?$/D')
                        ->afterStateHydrated(fn (TextInput $component, ?StoreSetting $record) => $component->state(PanelTools::decimal((int) ($record?->local_shipping_cents ?? 300)))),
                    TextInput::make('national_shipping_price')->label('Tarifa final de envío nacional')->prefix('$')->suffix('USD')->required()->default('5.00')
                        ->regex('/^[0-9]{1,7}([.,][0-9]{1,2})?$/D')
                        ->afterStateHydrated(fn (TextInput $component, ?StoreSetting $record) => $component->state(PanelTools::decimal((int) ($record?->national_shipping_cents ?? 500)))),
                    TextInput::make('free_shipping_from')->label('Envío gratis desde un subtotal de')->prefix('$')->suffix('USD')->nullable()
                        ->regex('/^[0-9]{1,7}([.,][0-9]{1,2})?$/D')
                        ->rule(fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                            if (is_scalar($value) && preg_match('/^0+(?:[.,]0{1,2})?$/D', trim((string) $value))) {
                                $fail('Indica un mínimo mayor que cero o deja vacío para desactivar la promoción.');
                            }
                        })
                        ->afterStateHydrated(fn (TextInput $component, ?StoreSetting $record) => $component->state($record?->free_shipping_from_cents === null ? null : PanelTools::decimal((int) $record->free_shipping_from_cents)))
                        ->helperText('Opcional. Deja vacío para no ofrecer envío gratis. El mínimo se compara con el subtotal de productos sin IVA.'),
                    TextInput::make('local_delivery_estimate')->label('Plazo estimado de envío local')->default('1 a 2 días laborables')
                        ->required(fn (Get $get): bool => (bool) $get('local_delivery_enabled'))->maxLength(180),
                    TextInput::make('national_delivery_estimate')->label('Plazo estimado de envío nacional')->default('3 a 5 días laborables')
                        ->required(fn (Get $get): bool => (bool) $get('national_delivery_enabled'))->maxLength(180),
                ])->columns(2)->columnSpanFull(),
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
            TextColumn::make('tax_rate_bps')->label('IVA general')->formatStateUsing(fn ($state): string => rtrim(rtrim(PanelTools::decimal((int) $state), '0'), '.') . '%'),
        ])->recordActions([static::editAction()->label('Editar mi tienda')])
          ->description('Personaliza los datos y la presentación que ven tus clientes. Los cambios se publican al guardar.')
          ->emptyStateHeading('Configuración de la tienda');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless($record?->id === 1, 403);
        $methods = ['pickup_enabled', 'local_delivery_enabled', 'national_delivery_enabled'];
        if (! collect($methods)->contains(fn (string $field): bool => (bool) ($data[$field] ?? $record->{$field}))) {
            throw ValidationException::withMessages(['pickup_enabled' => 'Activa al menos una opción de entrega para que los clientes puedan comprar.']);
        }
        foreach (['tax_rate_bps', 'local_shipping_cents', 'national_shipping_cents', 'free_shipping_from_cents'] as $field) {
            unset($data[$field]);
        }
        foreach (['tax_rate' => ['tax_rate_bps', 10000], 'local_shipping_price' => ['local_shipping_cents', 999999999], 'national_shipping_price' => ['national_shipping_cents', 999999999]] as $field => [$column, $maximum]) {
            if (array_key_exists($field, $data)) $data[$column] = static::parseMinorUnits($data[$field], $field, $maximum);
        }
        if (array_key_exists('free_shipping_from', $data)) {
            $value = $data['free_shipping_from'];
            $data['free_shipping_from_cents'] = $value === null || $value === '' ? null : static::parseMinorUnits($value, 'free_shipping_from', 999999999);
            if ($data['free_shipping_from_cents'] === 0) {
                throw ValidationException::withMessages(['free_shipping_from' => 'Indica un mínimo mayor que cero o deja vacío para desactivar la promoción.']);
            }
        }
        if (! empty($data['new_logo'])) $data['logo_path'] = $data['new_logo'];
        return parent::saveRecord($record, $data);
    }

    private static function parseMinorUnits(mixed $value, string $field, int $maximum): int
    {
        if (! is_scalar($value) || ! preg_match('/^([0-9]{1,7})(?:[.,]([0-9]{1,2}))?$/D', trim((string) $value), $matches)) {
            throw ValidationException::withMessages([$field => 'Escribe un valor de cero o más, con hasta dos decimales.']);
        }
        $amount = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
        if ($amount > $maximum) {
            throw ValidationException::withMessages([$field => $field === 'tax_rate' ? 'El porcentaje no puede superar el 100%.' : 'El importe supera el máximo permitido.']);
        }
        return $amount;
    }

    public static function getPages(): array { return ['index' => ManageStoreSettings::route('/')]; }
}
