<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">Дашборд сводки</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                @if ($latestDate)
                    Расчёт от {{ \Illuminate\Support\Carbon::parse($latestDate)->translatedFormat('d F Y') }}
                @else
                    Расчёт ещё не запускался — выполните
                    <code class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-300">php artisan forecast:calculate</code>
                @endif
            </p>
        </div>

        @if ($latestDate)
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Поиск по названию…"
                        class="w-48 rounded-lg border-gray-300 bg-white py-2.5 pl-9 pr-3.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-64 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500"
                    >
                </div>

                <select
                    wire:model.live="status"
                    class="rounded-lg border-gray-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                >
                    <option value="">Все статусы</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>

                @if ($status !== '' || $search !== '')
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.28 4.22a.75.75 0 0 0-1.06 1.06L8.94 10l-4.72 4.72a.75.75 0 1 0 1.06 1.06L10 11.06l4.72 4.72a.75.75 0 1 0 1.06-1.06L11.06 10l4.72-4.72a.75.75 0 0 0-1.06-1.06L10 8.94 5.28 4.22Z" clip-rule="evenodd" />
                        </svg>
                        Сбросить
                    </button>
                @endif
            </div>
        @endif
    </div>

    @if ($latestDate)
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($statuses as $case)
                <button
                    type="button"
                    wire:click="$set('status', '{{ $status === $case->value ? '' : $case->value }}')"
                    class="rounded-xl border bg-white p-4 text-left shadow-sm transition-all hover:shadow-md dark:bg-gray-900 {{ $status === $case->value ? 'border-indigo-400 ring-1 ring-indigo-400 dark:border-indigo-500' : 'border-gray-200 dark:border-gray-800' }}"
                >
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $case->accentClasses() }}"></span>
                        <p class="truncate text-xs font-medium text-gray-500 dark:text-gray-400">{{ $case->label() }}</p>
                    </div>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $statusCounts[$case->value] ?? 0 }}</p>
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ($logisticians as $logistician)
                <div class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M8 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3 17a5 5 0 0 1 10 0v.5A1.5 1.5 0 0 1 11.5 19h-7A1.5 1.5 0 0 1 3 17.5V17Z" />
                            <path d="M14.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM17 17.5c0 .17-.03.34-.08.5H19.5A1.5 1.5 0 0 0 21 16.5c0-2.3-1.87-4.16-4.17-4.5A4.98 4.98 0 0 1 18 15v2.5H17Z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $logistician->label() }}</p>
                        <p class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                            {{ $logisticianCounts[$logistician->value] ?? 0 }}
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">мест заказа</span>
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-2.5 text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                <span>Показано позиций: {{ count($results) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Позиция</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Группа</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Статус</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Дней запаса</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">D_final</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Логист</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($results as $result)
                            <tr wire:key="result-{{ $result->id }}" class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $result->product->name }}</td>
                                <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $result->product->abc_group ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $result->status->badgeClasses() }}">
                                        {{ $result->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $result->days_of_supply ?? '—' }}</td>
                                <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $result->d_final ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $result->logistician?->label() ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    @if ($status !== '' || $search !== '')
                                        Ничего не найдено. <button type="button" wire:click="resetFilters" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">Сбросить фильтры</button>
                                    @else
                                        Нет позиций.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
            Нет данных расчёта.
        </div>
    @endif
</div>
