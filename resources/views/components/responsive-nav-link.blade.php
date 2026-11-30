@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-xl px-4 py-3 text-sm font-semibold text-teal-800 bg-teal-50 focus:outline-none focus:ring-2 focus:ring-teal-600'
            : 'block w-full rounded-xl px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-teal-600';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
