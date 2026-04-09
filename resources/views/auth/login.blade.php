@extends('layouts/guest')

@section('page.title', 'Страница входа')

@section('content')
    <h2 class="fs-20 fw-bolder mb-4">{{ __('Страница входа') }}</h2>
    <h4 class="fs-13 fw-bold mb-2">{{ __('Войдите в свой аккаунт') }}</h4>
    <p class="fs-12 fw-medium text-muted">Thank you for get back <strong>Nelel</strong> web applications, let's access our the best recommendation for you.</p>
    <x-form action="{{ route('login') }}" class="w-100 mt-4 pt-2">
        <!-- Session Status -->
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <div class="mb-4">
            <x-error name="email" />
            <x-input type="email" name="email" placeholder="{{ __('Логин') }}" :value="old('email')" required autofocus />
        </div>
        <div class="mb-3">
            <x-error name="password" />
            <x-input type="password" name="password" placeholder="{{ __('Пароль') }}" required />
        </div>
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <x-checkbox name="remember">{{ __('Запомнить меня') }}</x-checkbox>
            </div>
            <div>
                <a href="{{ route('password.request') }}" class="fs-11 text-primary">{{ __('Забыли пароль?') }}</a>
            </div>
        </div>
        <div class="mt-5">
            <x-button size="lg" class="w-100">{{ __('Войти') }}</x-button>
        </div>
    </x-form>
    <div class="w-100 mt-5 text-center mx-auto">
        <div class="mb-4 border-bottom position-relative"><span class="small py-1 px-3 text-uppercase text-muted bg-white position-absolute translate-middle">or</span></div>
        <div class="d-flex align-items-center justify-content-center gap-2">
            <a href="javascript:void(0);" class="btn btn-light-brand flex-fill" data-bs-toggle="tooltip" data-bs-trigger="hover" title="Login with Facebook">
                <i class="feather-facebook"></i>
            </a>
            <a href="javascript:void(0);" class="btn btn-light-brand flex-fill" data-bs-toggle="tooltip" data-bs-trigger="hover" title="Login with Twitter">
                <i class="feather-twitter"></i>
            </a>
            <a href="javascript:void(0);" class="btn btn-light-brand flex-fill" data-bs-toggle="tooltip" data-bs-trigger="hover" title="Login with Github">
                <i class="feather-github text"></i>
            </a>
        </div>
    </div>
    <div class="mt-5 text-muted">
        <span>{{ __('Нет аккаунта?') }}</span>
        <a href="{{ route('register') }}" class="fw-bold">{{ __('Зарегистрироваться') }}</a>
    </div>
@endsection
