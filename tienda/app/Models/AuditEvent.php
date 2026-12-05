<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AuditEvent extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['metadata'=>'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public static function record(string $event, Model $subject, string $description, ?User $actor=null, array $metadata=[]): self
    {
        return static::create(['user_id'=>$actor?->id,'event'=>$event,'subject_type'=>class_basename($subject),'subject_id'=>$subject->getKey(),'description'=>mb_substr($description, 0, 250),'metadata'=>$metadata]);
    }
}
