@props(['name', 'size' => 'sm'])

@php
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $initials = '';

    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    $initials = $initials !== '' ? $initials : '?';
@endphp

<span {{ $attributes->class(['avatar', 'avatar-lg' => $size === 'lg']) }} aria-hidden="true">{{ $initials }}</span>
