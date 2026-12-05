<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['confirmed'=>'Confirmado','preparing'=>'En preparación','shipped'=>'Enviado','delivered'=>'Entregado','cancelled'=>'Cancelado'];
    protected $guarded = ['id'];
    protected $hidden = ['checkout_key'];
    protected function casts(): array { return ['subtotal_cents'=>'integer','shipping_cents'=>'integer','total_cents'=>'integer','confirmed_at'=>'datetime','cancelled_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function inventoryMovements(): HasMany { return $this->hasMany(InventoryMovement::class); }
    public function paymentAttempts(): HasMany { return $this->hasMany(PaymentAttempt::class); }
    public function emailDeliveries(): HasMany { return $this->hasMany(EmailDelivery::class); }
    public function getStatusLabelAttribute(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function canBeCancelled(): bool { return in_array($this->status, ['confirmed','preparing'], true); }
}
