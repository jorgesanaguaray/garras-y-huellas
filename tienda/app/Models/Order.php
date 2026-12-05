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
    protected function casts(): array { return ['subtotal_cents'=>'integer','shipping_cents'=>'integer','tax_cents'=>'integer','total_cents'=>'integer','tax_breakdown'=>'array','pricing_version'=>'integer','confirmed_at'=>'datetime','cancelled_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function inventoryMovements(): HasMany { return $this->hasMany(InventoryMovement::class); }
    public function paymentAttempts(): HasMany { return $this->hasMany(PaymentAttempt::class); }
    public function emailDeliveries(): HasMany { return $this->hasMany(EmailDelivery::class); }
    public function getStatusLabelAttribute(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function canBeCancelled(): bool { return in_array($this->status, ['confirmed','preparing'], true); }
    public function getTaxRecordedLabelAttribute(): string
    {
        return ($this->pricing_version ?? 1) >= 2 ? \App\Support\Money::format($this->tax_cents) : 'No registrado';
    }
    public function getTaxBreakdownLabelAttribute(): string
    {
        if (($this->pricing_version ?? 1) < 2) return 'No registrado';
        return collect($this->tax_breakdown ?? [])->map(function (array $line): string {
            $rate = (int) $line['rate_bps'];
            $fraction = $rate % 100;
            $percentage = (string) intdiv($rate, 100).($fraction ? ','.rtrim(str_pad((string) $fraction, 2, '0', STR_PAD_LEFT), '0') : '');
            return 'IVA '.$percentage.'%: base '.\App\Support\Money::format((int) $line['base_cents']).', impuesto '.\App\Support\Money::format((int) $line['tax_cents']);
        })->implode('; ') ?: 'Sin desglose';
    }
}
