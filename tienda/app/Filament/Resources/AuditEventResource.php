<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditEventResource\Pages\ManageAuditEvents;
use App\Models\AuditEvent;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditEventResource extends AdminResource
{
    protected static ?string $model = AuditEvent::class;
    protected static ?string $slug = 'actividad';
    protected static ?string $modelLabel = 'actividad';
    protected static ?string $pluralModelLabel = 'Registro de actividad';
    protected static string|\UnitEnum|null $navigationGroup = 'Configuración y registros';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('description')->label('Actividad')->columnSpanFull(),
            TextEntry::make('user.name')->label('Responsable')->placeholder('Sistema'),
            TextEntry::make('created_at')->label('Fecha y hora')->dateTime('d/m/Y H:i'),
            TextEntry::make('subject_id')->label('Número interno del registro')->placeholder('No corresponde'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('description')->label('Actividad realizada')->searchable()->wrap(),
            TextColumn::make('user.name')->label('Responsable')->searchable()->placeholder('Sistema'),
            TextColumn::make('created_at')->label('Fecha y hora')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([SelectFilter::make('user')->label('Responsable')->relationship('user', 'name')->searchable()])
          ->recordActions([ViewAction::make()->label('Ver actividad')])->defaultSort('id', 'desc')
          ->description('Historial de los cambios realizados en la tienda. Se conserva para consultar quién hizo cada operación.')
          ->emptyStateHeading('La actividad de la tienda aparecerá aquí');
    }

    public static function exportFields(): array { return ['Fecha' => 'created_at', 'Actividad' => 'description', 'Responsable' => 'user.name']; }
    public static function getPages(): array { return ['index' => ManageAuditEvents::route('/')]; }
}
