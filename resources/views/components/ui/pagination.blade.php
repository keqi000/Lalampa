@props(['paginator'])

@php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $firstPageInWindow = min($currentPage, max(1, $lastPage - 4));
    $lastPageInWindow = min($lastPage, $firstPageInWindow + 4);
@endphp

<div class="flex min-w-0 max-w-full flex-col gap-3"
     data-pagination-controls
     data-page-name="{{ $paginator->getPageName() }}"
     data-per-page="{{ $paginator->perPage() }}">
    <p class="hidden text-xs text-[#991B1B]" data-pagination-error role="status"></p>
    <div class="flex min-w-0 max-w-full flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-[#475569]">
            {{ $paginator->firstItem() ?? 0 }}-{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </p>
        <label class="flex items-center gap-2 text-xs text-[#475569]">
            Tampilkan
            <select class="input-field w-auto py-1.5" data-pagination-size aria-label="Jumlah item per halaman">
                @foreach([5, 10, 50] as $size)
                    <option value="{{ $size }}" @selected($paginator->perPage() === $size)>{{ $size }}</option>
                @endforeach
            </select>
            item per halaman
        </label>
    </div>
    <nav class="flex min-w-0 max-w-full flex-wrap items-center gap-1" data-pagination-links aria-label="Navigasi halaman">
        @if($paginator->onFirstPage())
            <span class="inline-flex h-9 w-9 items-center justify-center rounded border border-[#E2E8F0] text-[#94A3B8]" aria-disabled="true" aria-label="Halaman sebelumnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded border border-[#CBD5E1] text-[#334155] hover:bg-[#F1F5F9]" aria-label="Halaman sebelumnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
        @endif

        @foreach(range($firstPageInWindow, $lastPageInWindow) as $page)
            @if($page === $currentPage)
                <span class="inline-flex h-9 min-w-9 items-center justify-center rounded border border-[#1B4F72] bg-[#1B4F72] px-2 text-sm font-medium text-white" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="inline-flex h-9 min-w-9 items-center justify-center rounded border border-[#CBD5E1] px-2 text-sm text-[#334155] hover:bg-[#F1F5F9]">{{ $page }}</a>
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded border border-[#CBD5E1] text-[#334155] hover:bg-[#F1F5F9]" aria-label="Halaman berikutnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @else
            <span class="inline-flex h-9 w-9 items-center justify-center rounded border border-[#E2E8F0] text-[#94A3B8]" aria-disabled="true" aria-label="Halaman berikutnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </span>
        @endif
    </nav>
</div>
