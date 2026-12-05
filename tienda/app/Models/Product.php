<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use SoftDeletes;
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_active'=>'boolean','price_cents'=>'integer','stock'=>'integer','low_stock_threshold'=>'integer']; }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function inventoryMovements(): HasMany { return $this->hasMany(InventoryMovement::class); }
    public function orderItems(): HasMany { return $this->hasMany(OrderItem::class); }
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('category', fn (Builder $q) => $q->where('is_active', true)->where(fn (Builder $q) => $q->whereNull('catalog_id')->orWhereHas('catalog', fn (Builder $c) => $c->where('is_active',true))));
    }
    public function imageUrl(): string
    {
        if (!$this->image_path) { return asset('assets/favicon.svg'); }
        if (str_starts_with($this->image_path, 'assets/')) { return asset($this->image_path); }
        return config('filesystems.disks.public.driver') === 's3'
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('media.show', now()->addMinutes(15), ['path' => $this->image_path])
            : Storage::disk('public')->url($this->image_path);
    }
    public function getImageUrlAttribute(): string { return $this->imageUrl(); }
}
