@extends('layouts/guest')

@section('page.title', 'Забыли пароль')

@section('content')
    <h2 class="fs-20 fw-bolder mb-4">{{ __('Забыли пароль') }}</h2>
    <h4 class="fs-13 fw-bold mb-2">{{ __('Укажите логин или почту для сброса пароля') }}</h4>
    <p class="fs-12 fw-medium text-muted">Забыли пароль? Не проблема. Просто сообщите нам свой адрес электронной почты, и мы вышлем вам ссылку для сброса пароля, которая позволит вам выбрать новый.</p>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <x-form action="{{ route('password.email') }}" class="w-100 mt-4 pt-2">
        <div class="mb-4">
            <x-error name="email" />
            <x-input type="email" name="email" placeholder="{{ __('Логин') }}" required autofocus />
        </div>
        <div class="mt-4">
            <x-button size="lg" class="w-100">{{ __('Сбросить') }}</x-button>
        </div>
    </x-form>
    <div class="mt-5 text-muted">
        <a href="{{ route('login') }}" class="fw-bold">{{ __('Авторизоваться') }}</a>
    </div>
@endsection
