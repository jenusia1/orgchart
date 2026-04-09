@php use Illuminate\Support\Str; @endphp
@php($id = Str::uuid())
@props(['name' => 'file', 'class' => ''])

<div class="{{ $class }}">
    <label for="{{ $id }}" class="custom-file-upload">{{ $slot }}</label>
    <input name="{{ $name }}" type="file" id="{{ $id }}" style="display: none">
</div>
