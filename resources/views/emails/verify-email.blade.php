<x-email-layout
    title="Подтверждение email"
    subcopy="Если вы не регистрировались на нашем сайте, просто проигнорируйте это письмо"
>
    <h1>Здравствуйте, {{ $user->firstname }}!</h1>

    <p>Спасибо за регистрацию на сайте {{ config('app.name') }}.</p>

    <p>Для завершения регистрации и активации вашего аккаунта, пожалуйста, подтвердите ваш email адрес, нажав на кнопку ниже:</p>

    @slot('buttonText')
        Подтвердить email →
    @endslot

    @slot('buttonUrl')
        {{ $verificationUrl }}
    @endslot

    <div class="divider"></div>

    <p class="text-muted">
        Если кнопка не работает, скопируйте и вставьте ссылку в адресную строку браузера:<br>
        <span style="word-break: break-all;">{{ $verificationUrl }}</span>
    </p>

    <p class="text-muted" style="margin-top: 24px;">
        Ссылка действительна в течение 60 минут.
    </p>
</x-email-layout>
