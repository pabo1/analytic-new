@extends('layouts.guest')

@section('title', 'Код подтверждения')

@section('content')
    <h1 class="text-lg font-semibold">Код подтверждения</h1>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Введите 6-значный код из приложения-аутентификатора.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Код из приложения</label>
            <input
                id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus
                class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-center text-lg tracking-[0.3em] outline-none focus:border-indigo-500 dark:border-gray-700 dark:bg-gray-950"
            >
        </div>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
            Подтвердить
        </button>
    </form>

    <details class="mt-5 text-sm">
        <summary class="cursor-pointer text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Нет доступа к приложению? Использовать резервный код</summary>
        <form method="POST" action="{{ route('two-factor.login') }}" class="mt-3 space-y-3">
            @csrf
            <input
                name="recovery_code" type="text" placeholder="Резервный код" autocomplete="off"
                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 dark:border-gray-700 dark:bg-gray-950"
            >
            <button type="submit" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                Подтвердить резервным кодом
            </button>
        </form>
    </details>
@endsection
