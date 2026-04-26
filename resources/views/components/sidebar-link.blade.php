@props(['active' => false, 'icon' => null])

@php
$classes = $active 
    ? 'bg-gradient-to-r from-primary-700 to-primary-600 text-white shadow-sm' 
    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => "flex items-center rounded-xl px-3 py-2.5 transition $classes"]) }}>
    @if($icon)
        <span class="mr-3 shrink-0">
            {!! $icon !!}
        </span>
    @endif
    <span class="text-sm font-semibold">{{ $slot }}</span>
</a>
