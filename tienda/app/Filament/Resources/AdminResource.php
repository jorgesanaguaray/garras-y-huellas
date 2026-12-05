<?php

namespace App\Filament\Resources;

use App\Filament\Support\PanelTools;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

abstract class AdminResource extends Resource
{
    protected static bool $allowCreate = false;
    protected static bool $allowEdit = false;
    protected static array $editableFields = [];

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $action = $action instanceof UnitEnum ? $action->name : $action;
        if (! PanelTools::isAdministrator()) {
            return Response::deny('Solo un administrador activo puede consultar esta sección.');
        }
        if (in_array($action, ['delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'restore', 'restoreAny', 'replicate', 'reorder'], true)) {
            return Response::deny('Los registros se conservan para mantener el historial.');
        }
        if (($action === 'create' && ! static::$allowCreate) || ($action === 'update' && ! static::$allowEdit)) {
            return Response::deny('Esta operación no está disponible para este registro.');
        }
        return parent::getAuthorizationResponse($action, $record);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        return PanelTools::isAdministrator() ? $query : $query->whereRaw('1 = 0');
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()
            ->label('Agregar ' . static::getModelLabel())
            ->using(fn (array $data): Model => static::saveRecord(null, $data));
    }

    public static function editAction(): EditAction
    {
        return EditAction::make()->label('Editar')
            ->using(fn (Model $record, array $data): Model => static::saveRecord($record, $data));
    }

    public static function saveRecord(?Model $record, array $data): Model
    {
        abort_unless(PanelTools::isAdministrator(), 403);
        abort_unless($record ? static::canEdit($record) : static::canCreate(), 403);
        return DB::transaction(function () use ($record, $data): Model {
            $created = ! $record;
            $record ??= new (static::getModel());
            $record->fill(Arr::only($data, static::$editableFields));
            $record->save();
            PanelTools::audit($created ? 'admin.created' : 'admin.updated', $record,
                ($created ? 'Se agregó ' : 'Se actualizó ') . static::getModelLabel() . '.');
            return $record;
        });
    }

    public static function exportFields(): array
    {
        return [];
    }

    public static function csvAction(): Action
    {
        return Action::make('export_csv')->label('Descargar listado CSV')->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (): bool => PanelTools::isAdministrator())
            ->action(function (): StreamedResponse {
                abort_unless(PanelTools::isAdministrator(), 403);
                $fields = static::exportFields();
                $query = static::getEloquentQuery()->orderBy('id');
                return response()->streamDownload(function () use ($fields, $query): void {
                    $handle = fopen('php://output', 'w');
                    fwrite($handle, "\xEF\xBB\xBF");
                    fputcsv($handle, array_keys($fields));
                    foreach ($query->cursor() as $record) {
                        $row = [];
                        foreach ($fields as $field) {
                            $value = data_get($record, $field);
                            $row[] = PanelTools::csvValue(str_ends_with($field, '_cents') ? Money::format((int) $value) : $value);
                        }
                        fputcsv($handle, $row);
                    }
                    fclose($handle);
                }, static::getSlug() . '-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }
}
