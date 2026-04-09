<x-email-layout
    title="Платежный документ"
>
    <h1>Подтверждение оплаты</h1>
    <p>Пользователь: {{ $user->fullname }} ({{ $user->email }})</p>
    <p>Документ приложен к письму.</p>
</x-email-layout>
