@extends('layouts/guest')

@section('page.title', 'Новый пароль')

@section('content')
    <h2 class="fs-20 fw-bolder mb-4">{{ __('Укажите новый пароль') }}</h2>
    <h4 class="fs-13 fw-bold mb-2">{{ __('Укажите логин или почту для сброса пароля') }}</h4>
    <p class="fs-12 fw-medium text-muted">Забыли пароль? Не проблема. Просто сообщите нам свой адрес электронной почты, и мы вышлем вам ссылку для сброса пароля, которая позволит вам выбрать новый.</p>

    <x-form action="{{ route('password.store') }}" class="w-100 mt-4 pt-2">
        <x-input type="hidden" name="token" value="{{ $request->route('token') }}" />

        <div class="mb-4">
            <x-error name="email" />
            <x-input type="email" name="email" :value="old('email', $request->email)" required autofocus />
        </div>
        <div class="mb-2 generate-pass">
            <x-error name="password" />
            <div class="input-group field">
                <x-input id="newPassword" type="password" name="password" class="password" placeholder="{{ __('Пароль') }}" required />
                <div class="input-group-text c-pointer gen-pass" data-bs-toggle="tooltip" title="Generate Password"><i class="feather-hash"></i></div>
                <div class="input-group-text border-start bg-gray-2 c-pointer show-pass" data-bs-toggle="tooltip" title="Show/Hide Password"><i></i></div>
            </div>
            <div class="progress-bar mt-2">
                <div></div>
                <div></div>
                <div></div>
                <div></div>
            </div>
        </div>
        <div class="mb-4">
            <x-error name="password_confirmation" />
            <x-input type="password" name="password_confirmation" placeholder="{{ __('Пароль еще раз') }}" required />
        </div>
        <div class="mt-4">
            <x-button size="lg" class="w-100">{{ __('Изменить') }}</x-button>
        </div>
    </x-form>
    <div class="mt-5 text-muted">
        <a href="{{ route('login') }}" class="fw-bold">{{ __('Авторизоваться') }}</a>
    </div>
@endsection
