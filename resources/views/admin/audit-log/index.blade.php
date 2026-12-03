@extends('layouts.admin')

@section('title', 'Audit Log Sistem')
@section('breadcrumb', 'Audit Log')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Catatan Audit Log Sistem</h1>
        <p class="mt-1 text-sm text-[#475569]">Rekaman kronologis autentikasi, pengarsipan, verifikasi panduan, persetujuan laporan, dan perubahan data admin.</p>
    </div>

    <form method="GET" action="{{ route('admin.audit-log.index') }}" data-ajax-filter="audit-logs" class="panel p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
        <div class="flex-1">
            <label for="q" class="block text-xs font-medium text-[#475569] mb-1">Cari Aksi / Keterangan / IP</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Contoh: arsip.download, persetujuan, login..." class="input-field">
        </div>
        <div class="w-full sm:w-56">
            <label for="user_id" class="block text-xs font-medium text-[#475569] mb-1">Pengguna</label>
            <select id="user_id" name="user_id" class="input-field">
                <option value="">Semua Pengguna</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $userId === (string) $u->id)>{{ $u->name }} ({{ $u->role }})</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-56">
            <label for="action" class="block text-xs font-medium text-[#475569] mb-1">Aksi</label>
            <select id="action" name="action" class="input-field">
                <option value="">Semua Aksi</option>
                @foreach($actions as $availableAction)
                    <option value="{{ $availableAction }}" @selected($action === $availableAction)>{{ $availableAction }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="per_page" value="{{ $logs->perPage() }}">
        <a href="{{ route('admin.audit-log.index') }}" data-filter-reset="audit-logs" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="audit-logs" class="space-y-4">
    @if($logs->isEmpty())
        <x-ui.empty-state
            title="Belum ada rekaman audit"
            description="Setiap aktivitas penting pada sistem akan otomatis dicatat di sini."
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Kode Aksi</th>
                            <th>Keterangan</th>
                            <th>Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td class="font-code text-xs whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td class="text-sm whitespace-nowrap">{{ $log->user?->name ?: 'Sistem' }}</td>
                                <td class="font-code text-xs text-[#1B4F72] whitespace-nowrap">{{ $log->action }}</td>
                                <td class="text-sm text-[#334155]">{{ $log->keterangan ?: '-' }}</td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-ui.pagination :paginator="$logs" />
    </div>
</div>
@endsection
