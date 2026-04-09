@props(['color' => 'primary', 'size' => ''])

<button type="submit" {{ $attributes->class([
    "btn btn-{$color}", ($size ? "btn-{$size}" : ''),
]) }}>
    {{ $slot }}
</button>
