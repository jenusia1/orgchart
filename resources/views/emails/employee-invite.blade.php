<x-email-layout
    title="Добро пожаловать!"
    subcopy="Если у вас возникли вопросы, просто ответьте на это письмо."
>
    <h2>Здравствуйте, {{ $user->fullname }}!</h2>

    <p>Вас пригласили в систему для просмотра организационной схемы.</p>

    <p>Ваши данные для входа:</p>
    <ul>
        <li><strong>Email:</strong> {{ $user->email }}</li>
        <li><strong>Пароль:</strong> {{ $password }}</li>
    </ul>

    @slot('buttonText')
        Войти в систему
    @endslot

    @slot('buttonUrl')
        {{ route('login') }}
    @endslot

    <p>После входа вы сможете просматривать опубликованные схемы.</p>

    <p>С уважением,<br>Команда {{ config('app.name') }}</p>
</x-email-layout>
