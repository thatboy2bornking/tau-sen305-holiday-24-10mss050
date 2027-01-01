@props(['mark' => '&#9998;', 'title', 'message' => null])

<div {{ $attributes->class(['empty-state']) }}>
    <span class="empty-state-mark" aria-hidden="true">{!! $mark !!}</span>
    <h3>{{ $title }}</h3>

    @if ($message)
        <p>{{ $message }}</p>
    @endif

    {{ $slot }}
</div>
