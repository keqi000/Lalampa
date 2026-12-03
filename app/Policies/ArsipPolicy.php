<?php

namespace App\Policies;

use App\Models\Arsip;
use App\Models\User;

class ArsipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Arsip $arsip): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === 'pembuat';
    }

    public function update(User $user, Arsip $arsip): bool
    {
        return $user->role === 'admin' || ($user->id === $arsip->user_id && $arsip->laporan_id === null);
    }

    public function delete(User $user, Arsip $arsip): bool
    {
        return $user->role === 'admin' || ($user->id === $arsip->user_id && $arsip->laporan_id === null);
    }
}
