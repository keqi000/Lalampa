@extends('layouts.app')

@section('title', 'Notifikasi')
@section('breadcrumb', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Riwayat Notifikasi</h1>
            <p class="mt-1 text-sm text-[#475569]">Seluruh pembaruan panduan, antrian review, dan status persetujuan yang dikirim ke akun Anda.</p>
        </div>
        @if($notifications->isNotEmpty())
            <form method="POST" action="{{ route('notifikasi.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary">Tandai Semua Dibaca</button>
            </form>
        @endif
    </div>

    <div data-ajax-list="notifications" class="space-y-4">
    @if($notifications->isEmpty())
        <x-ui.empty-state
            title="Belum ada notifikasi masuk"
            description="Notifikasi akan tampil otomatis saat ada panduan baru, revisi laporan, antrian review, atau pengesahan dokumen."
            actionLabel="Kembali ke Dashboard"
            :actionUrl="route('dashboard')"
        />
    @else
        <div class="panel divide-y divide-[#E2E8F0]">
            @foreach($notifications as $notif)
                <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $notif->read_at ? 'bg-white' : 'bg-[#EFF6FF]/45' }}">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-[#0F172A]">{{ $notif->data['judul'] ?? 'Notifikasi Sistem' }}</p>
                            @if(! $notif->read_at)
                                <span class="px-1.5 py-0.5 rounded-[4px] bg-[#EFF6FF] border border-[#BFDBFE] text-[11px] font-medium text-[#1E40AF]">Belum dibaca</span>
                            @endif
                        </div>
                        <p class="text-sm text-[#334155] mt-1">{{ $notif->data['pesan'] ?? '' }}</p>
                        <p class="text-xs font-code text-[#64748B] mt-1">{{ $notif->created_at->translatedFormat('d F Y, H:i') }}</p>
                    </div>
                    <form method="POST" action="{{ route('notifikasi.read', $notif->id) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Buka Tautan</button>
                    </form>
                </div>
            @endforeach
        </div>

    @endif
    <x-ui.pagination :paginator="$notifications" />
    </div>
</div>
@endsection
