<x-email-layout
    title="Сброс пароля"
    subcopy="Если вы не запрашивали сброс пароля, просто проигнорируйте это письмо"
>
    <h1>Здравствуйте, {{ $user->name }}!</h1>

    <p>Вы получили это письмо, потому что мы получили запрос на сброс пароля для вашей учётной записи.</p>

    <div style="text-align: center;">
        <a href="{{ $url }}" class="button">
            Сбросить пароль →
        </a>
    </div>

    <div class="divider"></div>

    <p class="text-muted">
        Ссылка действительна в течение {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60) }} минут.
    </p>
</x-email-layout>
