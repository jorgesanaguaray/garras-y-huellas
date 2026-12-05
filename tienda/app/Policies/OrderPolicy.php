<?php
namespace App\Policies;
use App\Models\{Order, User};
class OrderPolicy extends AdminOnlyPolicy
{
    public function view(User $u, \Illuminate\Database\Eloquent\Model $model): bool { return $u->is_active && ($u->role==='admin' || (int)$model->user_id===(int)$u->id); }
    public function cancel(User $u, Order $order): bool { return $this->view($u,$order) && $order->canBeCancelled(); }
    public function create(User $u): bool { return false; }
}
