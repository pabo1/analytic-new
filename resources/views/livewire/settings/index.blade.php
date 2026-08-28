<div class="space-y-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Настройки</h1>
            <p class="mt-1 text-sm text-gray-500">Параметры расчёта прогноза и логистики (таблица sys_settings).</p>
        </div>
        @if ($saved)
            <span class="text-sm font-medium text-green-600">Сохранено</span>
        @endif
    </div>

    <form wire:submit="save" class="space-y-8">
        @foreach ($groups as $group => $settings)
            <section class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                <div class="border-b border-gray-200 bg-gray-50 px-4 py-3">
                    <h2 class="text-sm font-semibold text-gray-900">
                        {{ \App\Livewire\Settings\Index::GROUP_LABELS[$group] ?? $group }}
                    </h2>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach ($settings as $setting)
                        <div class="grid grid-cols-1 gap-2 px-4 py-4 sm:grid-cols-3 sm:items-start sm:gap-4">
                            <div class="sm:col-span-2">
                                <label for="value-{{ $setting->id }}" class="block text-sm font-medium text-gray-900">
                                    {{ $setting->label ?? $setting->key }}
                                </label>
                                @if ($setting->description)
                                    <p class="mt-1 text-sm text-gray-500">{{ $setting->description }}</p>
                                @endif
                                <p class="mt-1 font-mono text-xs text-gray-400">{{ $setting->key }}</p>
                            </div>
                            <div>
                                @if ($setting->type === 'boolean')
                                    <select
                                        id="value-{{ $setting->id }}"
                                        wire:model="values.{{ $setting->id }}"
                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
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
                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                @endif
                                @error("values.{$setting->id}")
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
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
                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
            >
                Сохранить
            </button>
        </div>
    </form>
</div>
