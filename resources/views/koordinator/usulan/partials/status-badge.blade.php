@php
    $classes = $status === 'done'
        ? 'bg-green-100 text-green-700 ring-green-200'
        : 'bg-amber-100 text-amber-700 ring-amber-200';
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $classes }}">
    {{ $status }}
</span>
