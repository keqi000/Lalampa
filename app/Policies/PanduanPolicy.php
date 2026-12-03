<?php

namespace App\Policies;

use App\Models\Panduan;
use App\Models\User;

class PanduanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Panduan $panduan): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === 'pembuat';
    }

    public function update(User $user, Panduan $panduan): bool
    {
        return $user->id === $panduan->pembuat_id
            && in_array($panduan->status, ['menunggu_kasubag', 'revisi'], true);
    }

    public function delete(User $user, Panduan $panduan): bool
    {
        return ($user->id === $panduan->pembuat_id && $panduan->status !== 'disetujui')
            || $user->role === 'admin';
    }

    public function verify(User $user, Panduan $panduan): bool
    {
        return $user->role === 'kasubag' && $panduan->status === 'menunggu_kasubag';
    }
}
