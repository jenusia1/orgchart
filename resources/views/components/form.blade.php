@props(['method' => 'POST'])

@php
    $method = strtoupper($method);
@endphp

<form {{ $attributes }} method="{{ $method }}">
    <x-errors />
    @csrf
    {{ $slot }}
</form>
