<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $userId = $request->query('user_id');

        $logs = AuditLog::with('user')
            ->when($userId, fn ($query) => $query->where('user_id', (int) $userId))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('action', 'like', $like)
                    ->orWhere('keterangan', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            }))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'role']);

        return view('admin.audit-log.index', compact('logs', 'users', 'q', 'userId'));
    }
}
