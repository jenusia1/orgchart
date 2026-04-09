<x-email-layout
    title="Активация промокода"
>
    <h1>Запрос на активацию промокода</h1>
    <p>Пользователь: {{ $user->fullname }} ({{ $user->email }})</p>
    <p>Промокод: <strong>{{ $promocode }}</strong></p>
</x-email-layout>
