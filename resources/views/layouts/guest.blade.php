<!DOCTYPE html>
<html lang="ru" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $title ?? 'Вход') — Автозаказ iiko</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        // Тот же скрипт, что и в layouts/app.blade.php - см. там подробный комментарий.
        function iikoResolveDark() {
            var stored = localStorage.getItem('theme');
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            return stored === 'dark' || (!stored && prefersDark);
        }
        if (iikoResolveDark()) {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="flex h-full flex-col items-center justify-center bg-gray-50 px-4 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    <div class="flex items-center gap-2 font-semibold text-gray-900 dark:text-gray-100">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M3 3a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v13H3V3Z" />
                <path d="M9 8a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v8H9V8Z" />
                <path d="M15 5a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v11h-3V5Z" />
            </svg>
        </span>
        <span>Автозаказ iiko</span>
    </div>

    <div class="mt-6 w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        {{-- Livewire-компоненты (Layout-атрибут) передают контент через $slot,
             обычные Blade-вьюхи (@extends) - через @yield('content'). Один
             layout обслуживает оба (auth/login.blade.php - первое,
             livewire/auth/two-factor-setup.blade.php - второе). --}}
        {{ $slot ?? '' }}
        @yield('content')
    </div>
</body>
</html>
