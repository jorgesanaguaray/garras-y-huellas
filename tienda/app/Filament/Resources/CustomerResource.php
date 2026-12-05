<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages\ManageCustomers;
use App\Filament\Support\UserActions;
use App\Models\User;
use App\Services\TransactionalMailService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomerResource extends AdminResource
{
    protected static ?string $model = User::class;
    protected static ?string $slug = 'clientes';
    protected static ?string $modelLabel = 'cliente';
    protected static ?string $pluralModelLabel = 'Clientes';
    protected static string|\UnitEnum|null $navigationGroup = 'Ventas y clientes';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 2;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['name', 'email', 'phone', 'address', 'is_active'];

    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('role', 'customer'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre completo')->required()->maxLength(150),
            TextInput::make('email')->label('Correo electrónico')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('phone')->label('Teléfono')->maxLength(30),
            Toggle::make('is_active')->label('Cuenta habilitada')->helperText('Deshabilitar impide iniciar sesión y realizar compras.'),
            Textarea::make('address')->label('Dirección')->rows(3)->maxLength(1500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Cliente')->searchable()->sortable(),
            TextColumn::make('email')->label('Correo')->searchable(),
            TextColumn::make('phone')->label('Teléfono')->searchable()->placeholder('Sin teléfono'),
            TextColumn::make('orders_count')->counts('orders')->label('Pedidos')->sortable(),
            TextColumn::make('email_verified_at')->label('Verificación de correo')->formatStateUsing(fn (): string => 'Verificado')->placeholder('Pendiente'),
            IconColumn::make('is_active')->label('Habilitada')->boolean(),
            TextColumn::make('created_at')->label('Registro')->date('d/m/Y')->sortable(),
        ])->filters([TernaryFilter::make('is_active')->label('Cuenta habilitada')])
            ->recordActions([static::editAction(), UserActions::resetPassword('customer')])
            ->defaultSort('created_at', 'desc')->emptyStateHeading('Todavía no se han registrado clientes');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless($record && $record->role === 'customer', 403);
        $emailChanged = $data['email'] !== $record->email;
        $record = parent::saveRecord($record, $data);
        if ($emailChanged) {
            $record->forceFill(['email_verified_at' => null])->save();
            app(TransactionalMailService::class)->sendVerification($record);
        }
        return $record;
    }

    public static function exportFields(): array { return ['Cliente' => 'name', 'Correo' => 'email', 'Teléfono' => 'phone', 'Dirección' => 'address', 'Habilitada' => 'is_active', 'Fecha de registro' => 'created_at']; }
    public static function getPages(): array { return ['index' => ManageCustomers::route('/')]; }
}
