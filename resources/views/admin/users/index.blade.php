@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('breadcrumb', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Manajemen Akun Pegawai</h1>
            <p class="mt-1 text-sm text-[#475569]">Seluruh akun internal didaftarkan oleh administrator dengan alamat email resmi yang wajib dan unik.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary shrink-0">Daftarkan Pegawai Baru</a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" data-ajax-filter="admin-users" class="panel p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
        <div class="flex-1">
            <label for="q" class="block text-xs font-medium text-[#475569] mb-1">Cari Pegawai</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nama, email, NIP, atau unit kerja..." class="input-field">
        </div>
        <div class="w-full sm:w-52">
            <label for="role" class="block text-xs font-medium text-[#475569] mb-1">Peran (Role)</label>
            <select id="role" name="role" class="input-field">
                <option value="">Semua Peran</option>
                @foreach(config('bpmp.roles') as $key => $label)
                    <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <a href="{{ route('admin.users.index') }}" data-filter-reset="admin-users" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="admin-users" class="space-y-4">
    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ledger-table">
                <thead>
                    <tr>
                        <th>Pegawai &amp; Email</th>
                        <th>NIP</th>
                        <th>Peran</th>
                        <th>Unit Kerja &amp; Jabatan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>
                                <p class="font-medium text-sm text-[#0F172A]">{{ $u->name }}</p>
                                <p class="text-xs text-[#475569]">{{ $u->email }}</p>
                            </td>
                            <td class="font-code text-xs text-[#334155] whitespace-nowrap">{{ $u->nip ?: '-' }}</td>
                            <td class="text-xs font-medium text-[#1B4F72] whitespace-nowrap">{{ $u->roleLabel() }}</td>
                            <td class="text-xs text-[#334155]">
                                <p>{{ $u->unit_kerja ?: '-' }}</p>
                                <p class="text-[#475569]">{{ $u->jabatan ?: '-' }}</p>
                            </td>
                            <td>
                                @if($u->is_active)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#F0FDF4] border border-[#BBF7D0] text-xs font-medium text-[#166534]">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#FEF2F2] border border-[#FECACA] text-xs font-medium text-[#991B1B]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                    @if(auth()->id() !== $u->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                            @csrf
                                            <button type="submit" class="btn {{ $u->is_active ? 'btn-danger-outline' : 'btn-primary' }} btn-sm">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-ui.pagination :paginator="$users" />
    </div>
</div>
@endsection
