<?php

namespace App\Filament\Support;

use App\Models\AuditEvent;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PanelTools
{
    public static function isAdministrator(): bool
    {
        $user = Filament::auth()->user();
        return $user !== null && $user->role === 'admin' && (bool) $user->is_active;
    }

    public static function uniqueSlug(string $model, string $name, ?int $except = null): string
    {
        $base = Str::slug($name) ?: 'producto';
        $slug = $base;
        $suffix = 2;
        while ($model::query()->where('slug', $slug)->when($except, fn ($query) => $query->whereKeyNot($except))->exists()) {
            $slug = $base . '-' . $suffix++;
        }
        return $slug;
    }

    public static function priceToCents(string $value): int
    {
        $value = str_replace(',', '.', trim($value));
        if (! preg_match('/^([0-9]{1,7})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw ValidationException::withMessages(['price' => 'Escribe un precio válido con hasta dos decimales.']);
        }
        $cents = ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
        if ($cents < 1) {
            throw ValidationException::withMessages(['price' => 'El precio debe ser mayor que cero.']);
        }
        return $cents;
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function audit(string $event, Model $record, string $description): void
    {
        AuditEvent::query()->create([
            'user_id' => Filament::auth()->id(),
            'event' => $event,
            'subject_type' => $record::class,
            'subject_id' => $record->getKey(),
            'description' => mb_substr($description, 0, 250),
            'metadata' => [],
        ]);
    }

    public static function orderStatuses(): array
    {
        return [
            'confirmed' => 'Confirmado',
            'preparing' => 'En preparación',
            'shipped' => 'Enviado',
            'delivered' => 'Entregado',
            'cancelled' => 'Cancelado',
        ];
    }

    public static function stockTypes(): array
    {
        return ['initial' => 'Stock inicial', 'in' => 'Entrada', 'sale' => 'Compra',
            'adjustment' => 'Ajuste', 'return' => 'Devolución'];
    }

    public static function emailStatuses(): array
    {
        return ['disabled' => 'Envío desactivado', 'pending' => 'Pendiente',
            'sent' => 'Enviado', 'failed' => 'No enviado'];
    }

    public static function csvValue(mixed $value): string
    {
        $value = is_bool($value) ? ($value ? 'Sí' : 'No') : (string) ($value ?? '');
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
