@props(['type' => 'success', 'dismissible' => true])

@php
    $role = in_array($type, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div {{ $attributes->class(['alert', 'alert-' . $type, 'alert-dismissible' => $dismissible, 'fade', 'show' => $dismissible]) }} role="{{ $role }}">
    {{ $slot }}

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss message"></button>
    @endif
</div>
