<?php
namespace App\Policies;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
class ReadOnlyAdminPolicy extends AdminOnlyPolicy
{
    public function create(User $u): bool { return false; }
    public function update(User $u, Model $model): bool { return false; }
}
