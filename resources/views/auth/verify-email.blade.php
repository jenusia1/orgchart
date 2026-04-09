@extends('layouts/guest')

@section('page.title', 'Спасибо за регистрацию')

@section('content')
    <h2 class="fs-20 fw-bolder mb-4">{{ __('Спасибо за регистрацию') }}</h2>
    <p class="fs-12 fw-medium text-muted">{{ __('Прежде чем начать, пожалуйста, подтвердите свой адрес электронной почты, перейдя по ссылке, которую мы только что вам отправили. Если вы не получили письмо, мы с удовольствием вышлем вам еще одно.') }}</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('На указанный вами при регистрации адрес электронной почты отправлена ​​новая ссылка для подтверждения.') }}
        </div>
    @endif

    <x-form action="{{ route('verification.send') }}" class="w-100 mt-4 pt-2">
        <x-button size="lg">{{ __('Отправить повторно') }}</x-button>
    </x-form>
@endsection

