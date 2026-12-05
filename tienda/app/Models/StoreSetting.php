<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class StoreSetting extends Model
{
    protected $guarded = ['id'];
    public static function current(): self
    {
        return static::firstOrCreate(['id'=>1], ['name'=>'Garras y Huellas','tagline'=>'Todo para cuidar sus mejores momentos','currency'=>'USD']);
    }
    public function logoUrl(): string
    {
        if (!$this->logo_path) { return asset('assets/favicon.svg'); }
        if (str_starts_with($this->logo_path, 'assets/')) { return asset($this->logo_path); }
        return config('filesystems.disks.public.driver') === 's3'
            ? Storage::disk('public')->temporaryUrl($this->logo_path, now()->addMinutes(15))
            : Storage::disk('public')->url($this->logo_path);
    }
}
