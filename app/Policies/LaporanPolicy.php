<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Laporan $laporan): bool
    {
        if ($user->id === $laporan->pembuat_id || $user->role === 'admin') {
            return true;
        }

        if ($user->isReviewer() && $laporan->status !== 'draft') {
            return true;
        }

        return $laporan->status === 'disetujui';
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === 'pembuat';
    }

    public function update(User $user, Laporan $laporan): bool
    {
        return $user->id === $laporan->pembuat_id
            && in_array($laporan->status, ['draft', 'revisi'], true);
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        return ($user->id === $laporan->pembuat_id && $laporan->status === 'draft')
            || $user->role === 'admin';
    }

    public function verifyBiodata(User $user, Laporan $laporan): bool
    {
        return $user->id === $laporan->pembuat_id
            && in_array($laporan->status, ['draft', 'revisi'], true);
    }

    public function review(User $user, Laporan $laporan): bool
    {
        return match ($user->role) {
            'spi' => $laporan->status === 'menunggu_spi',
            'kasubag' => $laporan->status === 'menunggu_kasubag',
            'kepala_bpmp' => $laporan->status === 'menunggu_kepala',
            default => false,
        };
    }
}
