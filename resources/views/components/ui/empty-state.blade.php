@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div class="panel px-6 py-10 text-center">
    <h2 class="text-base font-semibold text-[#0F172A]">{{ $title }}</h2>
    <p class="mt-1.5 text-sm text-[#475569] max-w-md mx-auto">{{ $description }}</p>
    @if($actionLabel && $actionUrl)
        <div class="mt-4">
            <a href="{{ $actionUrl }}" class="btn btn-primary">{{ $actionLabel }}</a>
        </div>
    @endif
</div>
