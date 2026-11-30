@props(['type' => '', 'message' => '', 'close' => true])
@php
    $colors = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
        default => 'border-sky-200 bg-sky-50 text-sky-900',
    };
@endphp
<div {{ $attributes->merge(['class' => "mb-3 rounded-xl border p-4 shadow-lg $colors"]) }} x-data="{ open: true }" x-cloak x-show="open" x-transition role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <div class="flex items-start gap-3">
        <p class="flex-1 text-sm font-medium">{{ $message }}</p>
        @if ($close)
            <button type="button" class="rounded-md p-1 focus:outline-none focus:ring-2 focus:ring-current" @click="open = false">
                <span class="sr-only">{{ __('Dismiss') }}</span>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6 6 18" /></svg>
            </button>
        @endif
    </div>
</div>
