@props([
    'user',
    'size' => 'h-10 w-10',
    'text' => 'text-sm',
    'class' => '',
])

@php
    $avatarUrl = $user->avatarUrl();
@endphp

@if ($avatarUrl)
    <img
        src="{{ $avatarUrl }}"
        alt="{{ $user->name }}"
        class="{{ trim($size . ' rounded-full object-cover ' . $class) }}"
    >
@else
    <div class="{{ trim('flex items-center justify-center rounded-full bg-gradient-to-br from-primary-700 to-primary-500 font-semibold text-white ' . $size . ' ' . $text . ' ' . $class) }}">
        {{ $user->avatarInitials() }}
    </div>
@endif
