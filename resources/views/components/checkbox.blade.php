@php use Illuminate\Support\Str; @endphp
@php($id = Str::uuid())
@props(['labelClass' => ''])

<div class="custom-control custom-checkbox">
    <input type="checkbox" class="custom-control-input" id="{{ $id }}" {{ $attributes->merge([
    'value' => 1
]) }}>
    <label class="custom-control-label c-pointer {{ $labelClass }}" for="{{ $id }}">{{ $slot }}</label>
</div>
