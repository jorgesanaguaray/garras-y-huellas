<?php

namespace App\Filament\Pages;

use App\Filament\Support\PanelTools;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Inicio';
    protected static ?string $title = 'Resumen de la tienda';

    public static function canAccess(): bool { return PanelTools::isAdministrator(); }

    protected function getHeaderActions(): array
    {
        return [Action::make('store')->label('Abrir la tienda')->icon('heroicon-o-arrow-top-right-on-square')->url(fn (): string => route('catalog'))->openUrlInNewTab()];
    }
}
