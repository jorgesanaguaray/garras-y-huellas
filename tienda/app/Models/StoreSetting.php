<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class StoreSetting extends Model
{
    protected $guarded = ['id'];
    protected $attributes = [
        'tax_rate_bps' => 1500, 'pickup_enabled' => true, 'local_delivery_enabled' => true,
        'national_delivery_enabled' => true, 'local_shipping_cents' => 300, 'national_shipping_cents' => 500,
        'local_delivery_estimate' => '1 a 2 días laborables', 'national_delivery_estimate' => '3 a 5 días laborables',
    ];
    protected function casts(): array
    {
        return ['tax_rate_bps' => 'integer', 'pickup_enabled' => 'boolean', 'local_delivery_enabled' => 'boolean',
            'national_delivery_enabled' => 'boolean', 'local_shipping_cents' => 'integer', 'national_shipping_cents' => 'integer',
            'free_shipping_from_cents' => 'integer'];
    }
    public static function current(): self
    {
        return static::firstOrCreate(['id'=>1], ['name'=>'Garras y Huellas','tagline'=>'Todo para cuidar sus mejores momentos','currency'=>'USD']);
    }
    public function logoUrl(): string
    {
        if (!$this->logo_path) { return asset('assets/favicon.svg'); }
        if (str_starts_with($this->logo_path, 'assets/')) { return asset($this->logo_path); }
        return config('filesystems.disks.public.driver') === 's3'
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('media.show', now()->addMinutes(15), ['path' => $this->logo_path])
            : Storage::disk('public')->url($this->logo_path);
    }
}
