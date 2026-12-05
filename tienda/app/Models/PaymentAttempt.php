<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PaymentAttempt extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['checkout_key'];
    protected function casts(): array { return ['amount_cents'=>'integer']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
