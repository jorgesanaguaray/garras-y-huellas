<?php
namespace App\Policies;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
class AdminOnlyPolicy
{
    protected function admin(User $u): bool { return $u->is_active && $u->role==='admin'; }
    public function viewAny(User $u): bool { return $this->admin($u); }
    public function view(User $u, Model $model): bool { return $this->admin($u); }
    public function create(User $u): bool { return $this->admin($u); }
    public function update(User $u, Model $model): bool { return $this->admin($u); }
    public function delete(User $u, Model $model): bool { return false; }
    public function deleteAny(User $u): bool { return false; }
    public function restore(User $u, Model $model): bool { return false; }
    public function forceDelete(User $u, Model $model): bool { return false; }
}
