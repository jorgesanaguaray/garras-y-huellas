<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
    public function catalog(): BelongsTo { return $this->belongsTo(Catalog::class); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
}
