<div class="space-y-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">Настройки</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Параметры расчёта прогноза и логистики (таблица sys_settings).</p>
        </div>
        @if ($saved)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-sm font-medium text-green-700 dark:bg-green-500/10 dark:text-green-400">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
                Сохранено
            </span>
        @endif
    </div>

    <form wire:submit="save" class="space-y-6">
        @foreach ($groups as $group => $settings)
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-200 bg-gray-50 px-5 py-3 dark:border-gray-800 dark:bg-gray-800/50">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                        {{ \App\Livewire\Settings\Index::GROUP_LABELS[$group] ?? $group }}
                    </h2>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($settings as $setting)
                        <div class="grid grid-cols-1 gap-3 px-5 py-4 sm:grid-cols-3 sm:items-start sm:gap-4">
                            <div class="sm:col-span-2">
                                <label for="value-{{ $setting->id }}" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $setting->label ?? $setting->key }}
                                </label>
                                @if ($setting->description)
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $setting->description }}</p>
                                @endif
                                <p class="mt-1.5 inline-block rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-500 dark:bg-gray-800 dark:text-gray-400">{{ $setting->key }}</p>
                            </div>
                            <div>
                                @if ($setting->type === 'boolean')
                                    <select
                                        id="value-{{ $setting->id }}"
                                        wire:model="values.{{ $setting->id }}"
                                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                                    >
                                        <option value="1">Да</option>
                                        <option value="0">Нет</option>
                                    </select>
                                @else
                                    <input
                                        id="value-{{ $setting->id }}"
                                        type="{{ in_array($setting->type, ['integer', 'float'], true) ? 'number' : 'text' }}"
                                        step="{{ $setting->type === 'float' ? '0.01' : '1' }}"
                                        wire:model="values.{{ $setting->id }}"
                                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                                    >
                                @endif
                                @error("values.{$setting->id}")
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div>
            <button
                type="submit"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500"
            >
                Сохранить
            </button>
        </div>
    </form>
</div>
