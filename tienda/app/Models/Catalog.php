<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Historical records retained for compatibility; no longer part of shop classification. */
class Catalog extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_active'=>'boolean','sort_order'=>'integer']; }
    public function categories(): HasMany { return $this->hasMany(Category::class); }
}
