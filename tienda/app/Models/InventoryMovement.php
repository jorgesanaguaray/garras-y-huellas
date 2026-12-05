<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InventoryMovement extends Model
{
    public const TYPES = ['initial'=>'Existencia inicial','in'=>'Entrada','sale'=>'Compra','adjustment'=>'Ajuste','return'=>'Devolución por cancelación'];
    protected $guarded = ['id'];
    protected function casts(): array { return ['before_stock'=>'integer','quantity'=>'integer','after_stock'=>'integer']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class)->withTrashed(); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
