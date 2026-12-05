<?php
namespace App\Services;

use App\Models\{AuditEvent, InventoryMovement, Product, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function adjust(Product $product, int $newStock, string $reason, ?User $actor=null): Product
    {
        if ($actor && (!$actor->is_active || $actor->role !== 'admin')) {
            abort(403);
        }
        if ($newStock < 0 || $newStock > 1000000) {
            throw ValidationException::withMessages(['stock'=>'Las existencias deben estar entre 0 y 1.000.000.']);
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 250) {
            throw ValidationException::withMessages(['reason'=>'Indica un motivo de 3 a 250 caracteres.']);
        }
        return DB::transaction(function () use ($product, $newStock, $reason, $actor) {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            if ($before === $newStock) { return $locked; }
            $locked->stock = $newStock;
            $locked->save();
            InventoryMovement::create([
                'product_id'=>$locked->id, 'user_id'=>$actor?->id, 'type'=>$newStock > $before ? 'in':'adjustment',
                'before_stock'=>$before, 'quantity'=>$newStock-$before, 'after_stock'=>$newStock, 'reason'=>$reason,
            ]);
            AuditEvent::record('inventory.adjusted', $locked, 'Existencias actualizadas: '.$reason, $actor, ['before'=>$before,'after'=>$newStock]);
            return $locked;
        }, 3);
    }
}
