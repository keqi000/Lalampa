@switch($name ?? '')
    @case('dashboard')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="3" y="3" width="8" height="8"/><rect x="13" y="3" width="8" height="5"/><rect x="13" y="10" width="8" height="11"/><rect x="3" y="13" width="8" height="8"/>
        </svg>
        @break
    @case('archive')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M3 4h18v4H3zM5 8v12h14V8M9 12h6"/>
        </svg>
        @break
    @case('guide')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M4 4h11l5 5v11H4z"/><path d="M15 4v5h5M8 13h8M8 17h5"/>
        </svg>
        @break
    @case('report')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M5 3h14v18H5z"/><path d="M9 8h6M9 12h6M9 16h4"/>
        </svg>
        @break
    @case('verify')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M4 4h16v16H4z"/><path d="M8 12.5l2.5 2.5L16 9"/>
        </svg>
        @break
    @case('approval')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M9 5H5v16h14V5h-4"/><path d="M9 3h6v4H9z"/><path d="M9 13l2 2 4-4"/>
        </svg>
        @break
    @case('admin')
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path d="M12 3l8 4v6c0 4.5-3.4 7.5-8 9-4.6-1.5-8-4.5-8-9V7l8-4z"/>
        </svg>
        @break
@endswitch
