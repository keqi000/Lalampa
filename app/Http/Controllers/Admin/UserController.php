<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private NotifikasiService $notifikasiService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('nip', 'like', $like)
                    ->orWhere('unit_kerja', 'like', $like);
            }))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'role'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $plainPassword = $validated['password'];

        $user = User::create([
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?: null,
            'email' => $validated['email'],
            'password' => Hash::make($plainPassword),
            'role' => $validated['role'],
            'unit_kerja' => $validated['unit_kerja'] ?? null,
            'jabatan' => $validated['jabatan'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        AuditLog::record('admin.user.create', $user, "Mendaftarkan akun {$user->email} ({$user->role})", $request->user()->id);
        $this->notifikasiService->kirimAkunBaru($user, $plainPassword);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Akun {$user->name} ({$user->email}) berhasil dibuat dan notifikasi kredensial telah dikirim.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isSelf = $request->user()->id === $user->id;

        $payload = [
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?: null,
            'email' => $validated['email'],
            'role' => $isSelf ? $user->role : $validated['role'],
            'unit_kerja' => $validated['unit_kerja'] ?? null,
            'jabatan' => $validated['jabatan'] ?? null,
            'is_active' => $isSelf ? true : $request->boolean('is_active', true),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        AuditLog::record('admin.user.update', $user, "Memperbarui data akun {$user->email}", $request->user()->id);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data pegawai {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun administrator Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        AuditLog::record('admin.user.toggle', $user, "Akun {$user->email} {$state}", $request->user()->id);

        return back()->with('status', "Akun {$user->name} berhasil {$state}.");
    }
}
