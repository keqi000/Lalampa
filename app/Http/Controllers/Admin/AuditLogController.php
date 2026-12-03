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
        $action = trim((string) $request->query('action', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $logs = AuditLog::with('user')
            ->when($userId, fn ($query) => $query->where('user_id', (int) $userId))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('action', 'like', $like)
                    ->orWhere('keterangan', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            }))
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'role']);
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit-log.index', compact('logs', 'users', 'q', 'userId', 'action', 'actions'));
    }
}
