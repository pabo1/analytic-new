<div class="mx-auto max-w-lg space-y-8 pb-20">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">Аккаунт</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
        </div>
        @if ($saved)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-sm font-medium text-green-700 dark:bg-green-500/10 dark:text-green-400">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
                Пароль изменён
            </span>
        @endif
    </div>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-200 bg-gray-50 px-5 py-3 dark:border-gray-800 dark:bg-gray-800/50">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Смена пароля</h2>
        </div>

        <form wire:submit="updatePassword" class="space-y-4 px-5 py-5">
            <div>
                <label for="current_password" class="block text-sm font-medium text-gray-900 dark:text-gray-100">Текущий пароль</label>
                <input
                    id="current_password" wire:model="current_password" type="password" autocomplete="current-password"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                >
                @error('current_password')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-900 dark:text-gray-100">Новый пароль</label>
                <input
                    id="password" wire:model="password" type="password" autocomplete="new-password"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                >
                @error('password')
                    <p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-900 dark:text-gray-100">Повторите новый пароль</label>
                <input
                    id="password_confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500"
            >
                Сменить пароль
            </button>
        </form>
    </section>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        Двухфакторная аутентификация подключена и обязательна — управление резервными кодами пока доступно только через администратора.
    </p>
</div>
