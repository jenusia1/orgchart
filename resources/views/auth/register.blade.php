@extends('layouts/guest')

@section('page.title', __('Регистрация'))

@section('content')
    <h2 class="fs-20 fw-bolder mb-4">{{ __('Регистрация') }}</h2>
    <h4 class="fs-13 fw-bold mb-2">Manage all your Duralux crm</h4>
    <p class="fs-12 fw-medium text-muted">Let's get you all setup, so you can verify your personal account and begine setting up your profile.</p>
    <x-form action="{{ route('register') }}" class="w-100 mt-4 pt-2">
        <div class="mb-1">
            <x-error name="firstname" />
            <x-input name="firstname" placeholder="{{ __('Имя') }}" :value="old('firstname')" required />
        </div>
        <div class="mb-1">
            <x-error name="lastname" />
            <x-input name="lastname" placeholder="{{ __('Фамилия') }}" :value="old('lastname')" required />
        </div>
        <div class="mb-3">
            <x-error name="middlename" />
            <x-input name="middlename" placeholder="{{ __('Отчество') }}" :value="old('middlename')" required />
        </div>
        <div class="mb-3">
            <x-error name="email" />
            <x-input type="email" name="email" placeholder="{{ __('E-mail') }}" :value="old('email')" required />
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
            <x-checkbox name="agreement" labelClass="text-muted">Даю согласие на обработку <a href="">персональных данных</a>.</x-checkbox>
        </div>
        <x-button size="lg" class="w-100 mt-5">{{ __('Создать аккаунт') }}</x-button>
    </x-form>
    <div class="mt-5 text-muted">
        <span>{{ __('Уже есть аккаунт?') }}</span>
        <a href="{{ route('login') }}" class="fw-bold">{{ __('Авторизоваться') }}</a>
    </div>
@endsection
