<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmailDeliveryResource\Pages\ManageEmailDeliveries;
use App\Filament\Support\PanelTools;
use App\Models\EmailDelivery;
use App\Services\TransactionalMailService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmailDeliveryResource extends AdminResource
{
    protected static ?string $model = EmailDelivery::class;
    protected static ?string $slug = 'correos';
    protected static ?string $modelLabel = 'notificación por correo';
    protected static ?string $pluralModelLabel = 'Notificaciones por correo';
    protected static string|\UnitEnum|null $navigationGroup = 'Configuración y registros';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';
    protected static ?int $navigationSort = 2;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('recipient')->label('Destinatario'),
            TextEntry::make('subject')->label('Asunto'),
            TextEntry::make('status')->label('Estado')->formatStateUsing(fn ($state): string => PanelTools::emailStatuses()[$state] ?? 'Pendiente'),
            TextEntry::make('attempts')->label('Intentos'),
            TextEntry::make('order.number')->label('Pedido relacionado')->placeholder('No corresponde'),
            TextEntry::make('created_at')->label('Fecha de registro')->dateTime('d/m/Y H:i'),
            TextEntry::make('sent_at')->label('Enviado el')->dateTime('d/m/Y H:i')->placeholder('Todavía no enviado'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('recipient')->label('Destinatario')->searchable(),
            TextColumn::make('subject')->label('Asunto')->searchable()->wrap(),
            TextColumn::make('status')->label('Estado')->badge()->formatStateUsing(fn ($state): string => PanelTools::emailStatuses()[$state] ?? 'Pendiente')
                ->color(fn ($state): string => match ($state) { 'sent' => 'success', 'failed' => 'danger', 'disabled' => 'gray', default => 'warning' }),
            TextColumn::make('attempts')->label('Intentos'),
            TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('sent_at')->label('Envío')->dateTime('d/m/Y H:i')->placeholder('No enviado'),
        ])->filters([SelectFilter::make('status')->label('Estado')->options(PanelTools::emailStatuses())])
          ->recordActions([
              ViewAction::make()->label('Ver registro'),
              Action::make('retry')->label('Reintentar envío')->icon('heroicon-o-arrow-path')
                  ->authorize(fn (): bool => PanelTools::isAdministrator() && (bool) config('shop.mail_enabled'))
                  ->visible(fn (EmailDelivery $record): bool => (bool) config('shop.mail_enabled') && in_array($record->status, ['disabled', 'failed'], true))
                  ->requiresConfirmation()
                  ->action(function (EmailDelivery $record): void {
                      abort_unless(PanelTools::isAdministrator() && config('shop.mail_enabled'), 403);
                      app(TransactionalMailService::class)->retry($record);
                      Notification::make()->title('Solicitud de envío registrada')->success()->send();
                  }),
          ])->description(config('shop.mail_enabled') ? 'Consulta el resultado de las notificaciones enviadas por la tienda.' : 'El envío de correos está desactivado por decisión del propietario. Los registros marcados como desactivados no se han enviado.')
          ->defaultSort('id', 'desc')->emptyStateHeading('Todavía no hay notificaciones registradas');
    }

    public static function exportFields(): array { return ['Destinatario' => 'recipient', 'Asunto' => 'subject', 'Estado' => 'status', 'Intentos' => 'attempts', 'Registro' => 'created_at', 'Envío' => 'sent_at']; }
    public static function getPages(): array { return ['index' => ManageEmailDeliveries::route('/')]; }
}
