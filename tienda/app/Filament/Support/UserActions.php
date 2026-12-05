<?php

namespace App\Filament\Support;

use App\Models\User;
use App\Rules\PasswordByteLength;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class UserActions
{
    public static function resetPassword(string $role): Action
    {
        return Action::make('reset_password')->label('Restablecer contraseña')->icon('heroicon-o-key')
            ->authorize(fn (): bool => PanelTools::isAdministrator())
            ->visible(fn (User $record): bool => $record->role === $role && $record->id !== auth()->id())
            ->schema([
                TextInput::make('new_password')->label('Nueva contraseña')->password()->revealable()->required()
                    ->rule(Password::min(10)->letters()->numbers())->rule(new PasswordByteLength)->maxLength(72)->helperText('Al menos 10 caracteres, con letras y números.'),
                TextInput::make('new_password_confirmation')->label('Repetir contraseña')->password()->required()->same('new_password'),
                Textarea::make('reason')->label('Motivo')->required()->minLength(5)->maxLength(180),
            ])->modalDescription('Comunica la nueva contraseña a la persona por un medio privado. Se cerrarán sus sesiones actuales.')
            ->action(function (User $record, array $data) use ($role): void {
                abort_unless(PanelTools::isAdministrator() && $record->role === $role && $record->id !== auth()->id(), 403);
                DB::transaction(function () use ($record, $data): void {
                    $record->forceFill(['password' => Hash::make($data['new_password']), 'remember_token' => Str::random(60)])->save();
                    DB::table('sessions')->where('user_id', $record->id)->delete();
                    PanelTools::audit('account.password_reset_by_admin', $record, 'Un administrador restableció la contraseña. Motivo: ' . $data['reason']);
                });
                Notification::make()->title('Contraseña restablecida')->success()->send();
            });
    }
}
