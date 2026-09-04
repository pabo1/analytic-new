<div>
    @if (! $confirmed)
        <h1 class="text-lg font-semibold">Подключите приложение-аутентификатор</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Без этого шага доступа к приложению нет — двухфакторная аутентификация обязательна.
            Отсканируйте QR-код в Google Authenticator, Authy или аналоге.
        </p>

        <div class="mt-4 flex justify-center rounded-lg bg-white p-3">
            {!! auth()->user()->twoFactorQrCodeSvg() !!}
        </div>

        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Не получается отсканировать? Ввести код вручную</summary>
            <code class="mt-2 block break-all rounded-lg bg-gray-100 px-3 py-2 text-xs dark:bg-gray-800">{{ decrypt(auth()->user()->two_factor_secret) }}</code>
        </details>

        <form wire:submit="confirm" class="mt-5 space-y-4">
            <div>
                <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Код из приложения</label>
                <input
                    id="code" wire:model="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus
                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-center text-lg tracking-[0.3em] outline-none focus:border-indigo-500 dark:border-gray-700 dark:bg-gray-950"
                >
                @error('code')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                Подтвердить
            </button>
        </form>
    @else
        <h1 class="text-lg font-semibold">Готово</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Двухфакторная аутентификация включена. Сохраните резервные коды — каждый работает один раз,
            если телефон с приложением недоступен.
        </p>

        <div class="mt-4 grid grid-cols-2 gap-2 rounded-lg bg-gray-100 p-3 font-mono text-xs dark:bg-gray-800">
            @foreach ($recoveryCodes as $recoveryCode)
                <span>{{ $recoveryCode }}</span>
            @endforeach
        </div>

        <button wire:click="finish" type="button" class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
            Я сохранил коды — перейти в приложение
        </button>
    @endif
</div>
