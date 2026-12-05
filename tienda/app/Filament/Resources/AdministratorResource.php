<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdministratorResource\Pages\ManageAdministrators;
use App\Filament\Support\PanelTools;
use App\Filament\Support\UserActions;
use App\Models\User;
use App\Rules\PasswordByteLength;
use App\Services\TransactionalMailService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdministratorResource extends AdminResource
{
    protected static ?string $model = User::class;
    protected static ?string $slug = 'administradores';
    protected static ?string $modelLabel = 'administrador';
    protected static ?string $pluralModelLabel = 'Administradores';
    protected static string|\UnitEnum|null $navigationGroup = 'Configuración y registros';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?int $navigationSort = 5;
    protected static bool $allowCreate = true;
    protected static bool $allowEdit = true;
    protected static array $editableFields = ['name', 'email', 'phone', 'is_active'];

    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('role', 'admin'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre completo')->required()->maxLength(150),
            TextInput::make('email')->label('Correo electrónico')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('phone')->label('Teléfono')->maxLength(30),
            Toggle::make('is_active')->label('Cuenta habilitada')->default(true)
                ->disabled(fn (?User $record): bool => $record?->id === auth()->id()),
            TextInput::make('password')->label('Contraseña inicial')->password()->revealable()->required()
                ->rule(Password::min(10)->letters()->numbers())->rule(new PasswordByteLength)->maxLength(72)
                ->visible(fn (string $operation): bool => $operation === 'create'),
            TextInput::make('password_confirmation')->label('Repetir contraseña')->password()->required()->same('password')->dehydrated(false)
                ->visible(fn (string $operation): bool => $operation === 'create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Administrador')->searchable(),
            TextColumn::make('email')->label('Correo')->searchable(),
            IconColumn::make('is_active')->label('Habilitada')->boolean(),
            TextColumn::make('email_verified_at')->label('Correo')->formatStateUsing(fn (): string => 'Verificado')->placeholder('Verificación pendiente'),
            TextColumn::make('created_at')->label('Registro')->date('d/m/Y'),
        ])->recordActions([static::editAction(), UserActions::resetPassword('admin')])
          ->emptyStateHeading('Administradores de la tienda')
          ->description('Solo los administradores autorizados pueden agregar estas cuentas. El registro público siempre crea clientes.');
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless(PanelTools::isAdministrator(), 403);
        return DB::transaction(function () use ($record, $data): User {
            $created = ! $record;
            if ($record) {
                abort_unless($record->role === 'admin', 403);
                if ($record->id === auth()->id() && array_key_exists('is_active', $data) && ! $data['is_active']) {
                    throw ValidationException::withMessages(['is_active' => 'No puedes deshabilitar tu propia cuenta.']);
                }
                $emailChanged = $record->email !== $data['email'];
                $record = parent::saveRecord($record, $data);
                if ($emailChanged) {
                    $record->forceFill(['email_verified_at' => null])->save();
                    app(TransactionalMailService::class)->sendVerification($record);
                }
                return $record;
            }
            $record = User::query()->create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                'password' => $data['password'], 'role' => 'admin', 'is_active' => $data['is_active'] ?? true,
            ]);
            PanelTools::audit('admin.invited', $record, 'Un administrador autorizado creó una cuenta administrativa.');
            app(TransactionalMailService::class)->sendVerification($record);
            return $record;
        });
    }

    public static function getPages(): array { return ['index' => ManageAdministrators::route('/')]; }
}
