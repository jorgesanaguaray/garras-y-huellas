<?php
namespace App\Services;

use App\Models\{AuditEvent, InventoryMovement, Order, Product, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function transition(Order $order, string $status, ?User $actor=null): Order
    {
        if ($actor && (!$actor->is_active || ($actor->role !== 'admin' && ($status !== 'cancelled' || (int)$order->user_id !== (int)$actor->id)))) { abort(403); }
        if (!array_key_exists($status,Order::STATUSES)) {
            throw ValidationException::withMessages(['status'=>'Selecciona un estado válido.']);
        }
        return DB::transaction(function () use ($order,$status,$actor) {
            $locked=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($actor && $actor->role !== 'admin') {
                abort_unless($actor->is_active && $status === 'cancelled' && (int)$locked->user_id === (int)$actor->id, 403);
                if (!in_array($locked->status, ['confirmed', 'cancelled'], true)) {
                    throw ValidationException::withMessages(['status'=>'Este pedido ya está en preparación y no admite cancelación desde tu cuenta.']);
                }
            }
            if ($locked->status === $status) { return $locked; }
            $allowed=['confirmed'=>['preparing','cancelled'],'preparing'=>['shipped','cancelled'],'shipped'=>['delivered'],'delivered'=>[],'cancelled'=>[]];
            if (!in_array($status,$allowed[$locked->status]??[],true)) {
                throw ValidationException::withMessages(['status'=>'No se puede cambiar de «'.$locked->status_label.'» a «'.Order::STATUSES[$status].'».']);
            }
            if ($status === 'cancelled') {
                if (!$locked->user_id && str_starts_with($locked->notes??'','Pedido anterior')) {
                    throw ValidationException::withMessages(['status'=>'Los pedidos históricos anteriores se conservan únicamente para consulta.']);
                }
                $items=$locked->items()->orderBy('product_id')->get();
                $products=Product::withTrashed()->whereIn('id',$items->pluck('product_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($items as $item) {
                    $product=$products[$item->product_id]??null;
                    if (!$product) { continue; }
                    $before=$product->stock; $product->stock=$before+$item->quantity; $product->save();
                    InventoryMovement::create(['product_id'=>$product->id,'user_id'=>$actor?->id,'order_id'=>$locked->id,'type'=>'return','before_stock'=>$before,'quantity'=>$item->quantity,'after_stock'=>$product->stock,'reason'=>'Cancelación del pedido '.$locked->number]);
                }
                $locked->cancelled_at=now();
            }
            $before=$locked->status; $locked->status=$status; $locked->save();
            AuditEvent::record('order.status_changed',$locked,'Estado del pedido actualizado.',$actor,['before'=>$before,'after'=>$status]);
            return $locked->load('items');
        }, 3);
    }
}
