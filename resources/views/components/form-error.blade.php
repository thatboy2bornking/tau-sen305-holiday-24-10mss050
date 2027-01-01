@props(['name', 'id' => null])

@error($name)
    <div @if ($id) id="{{ $id }}" @endif class="invalid-feedback d-block">{{ $message }}</div>
@enderror
