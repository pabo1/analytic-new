<!DOCTYPE html>
<html lang="ru" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Автозаказ iiko' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script>
        // Синхронно, до первой отрисовки — чтобы не мигало не той темой при загрузке.
        // Класс на <html> ставим и здесь (до Alpine), и в alpine:init/livewire:navigated
        // ниже — иначе при переходе по вкладкам через wire:navigate сервер перерисовывает
        // <html> без класса dark (он серверу неизвестен, это чисто клиентское состояние),
        // и тема слетает на светлую при каждой навигации.
        function iikoResolveDark() {
            var stored = localStorage.getItem('theme');
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            return stored === 'dark' || (!stored && prefersDark);
        }
        if (iikoResolveDark()) {
            document.documentElement.classList.add('dark');
        }
        document.addEventListener('alpine:init', () => {
            // Store, а не x-data на <body>: <body> пересоздаётся при каждом
            // wire:navigate, а Alpine.store живёt в JS и переживает морфинг DOM.
            Alpine.store('theme', {
                dark: document.documentElement.classList.contains('dark'),
                toggle() {
                    this.dark = !this.dark;
                    document.documentElement.classList.toggle('dark', this.dark);
                    localStorage.setItem('theme', this.dark ? 'dark' : 'light');
                },
            });
        });
        document.addEventListener('livewire:navigated', () => {
            document.documentElement.classList.toggle('dark', Alpine.store('theme').dark);
        });
    </script>
</head>
<body class="h-full bg-gray-50 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    <div class="min-h-full">
        <nav class="sticky top-0 z-10 border-b border-gray-200 bg-white/80 backdrop-blur-sm dark:border-gray-800 dark:bg-gray-950/80">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-8">
                    <span class="flex items-center gap-2 font-semibold text-gray-900 dark:text-gray-100">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M3 3a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v13H3V3Z" />
                                <path d="M9 8a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v8H9V8Z" />
                                <path d="M15 5a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v11h-3V5Z" />
                            </svg>
                        </span>
                        <span class="hidden sm:inline">Автозаказ iiko</span>
                    </span>

                    <div class="flex items-center gap-1">
                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            class="rounded-full px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                        >Дашборд сводки</a>
                        <a
                            href="{{ route('ask') }}"
                            wire:navigate
                            class="rounded-full px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs('ask') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                        >Спросить</a>
                        <a
                            href="{{ route('settings') }}"
                            wire:navigate
                            class="rounded-full px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs('settings') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                        >Настройки</a>
                        {{-- Отдельное Nuxt-приложение за тем же nginx (см. docker/nginx.conf) -
                             обычная ссылка, не wire:navigate (тот - только для Livewire-страниц). --}}
                        <a
                            href="/ai-analytics/"
                            class="rounded-full px-3 py-1.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                        >AI-Аналитика</a>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="$store.theme.toggle()"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                        :aria-label="$store.theme.dark ? 'Включить светлую тему' : 'Включить тёмную тему'"
                    >
                        <svg x-show="!$store.theme.dark" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M17.293 13.293A8 8 0 0 1 6.707 2.707a8.001 8.001 0 1 0 10.586 10.586Z" />
                        </svg>
                        <svg x-show="$store.theme.dark" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10 2a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0V3a1 1 0 0 1 1-1Zm4.95 2.05a1 1 0 0 1 0 1.414l-.707.707a1 1 0 1 1-1.414-1.414l.707-.707a1 1 0 0 1 1.414 0ZM18 10a1 1 0 0 1-1 1h-1a1 1 0 1 1 0-2h1a1 1 0 0 1 1 1ZM4.464 4.464a1 1 0 0 1 1.414 0l.707.707A1 1 0 1 1 5.17 6.585l-.707-.707a1 1 0 0 1 0-1.414ZM10 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM4 10a1 1 0 0 1-1 1H2a1 1 0 1 1 0-2h1a1 1 0 0 1 1 1Zm1.879 3.536a1 1 0 0 1 0 1.414l-.707.707a1 1 0 1 1-1.414-1.414l.707-.707a1 1 0 0 1 1.414 0ZM10 16a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0v-1a1 1 0 0 1 1-1Zm4.243-1.05a1 1 0 0 1 1.414 0l.707.707a1 1 0 1 1-1.414 1.414l-.707-.707a1 1 0 0 1 0-1.414Z" />
                        </svg>
                    </button>

                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="rounded-full px-3 py-1.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                            >Выйти ({{ auth()->user()->email }})</button>
                        </form>
                    @endauth
                </div>
            </div>
        </nav>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
