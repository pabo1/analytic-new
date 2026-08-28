<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">Спросить</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Задайте вопрос на естественном языке — он будет переведён в безопасный запрос к витрине прогноза.
        </p>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <form wire:submit="ask" class="space-y-3">
            <textarea
                wire:model="question"
                wire:loading.attr="disabled"
                wire:target="ask"
                rows="2"
                autofocus
                placeholder="Например: сколько позиций сейчас в статусе СРОЧНО? (Enter — отправить, Shift+Enter — новая строка)"
                @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.ask() }"
                class="block w-full resize-none rounded-lg border-gray-300 px-3.5 py-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500"
            ></textarea>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="ask"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 disabled:opacity-50"
                >
                    <svg wire:loading wire:target="ask" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="ask">Спросить</span>
                    <span wire:loading wire:target="ask">Думаю…</span>
                </button>
            </div>
        </form>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($examples as $example)
                <button
                    type="button"
                    x-on:click="$wire.question = @js($example); $wire.ask()"
                    wire:loading.attr="disabled"
                    wire:target="ask"
                    class="rounded-full border border-gray-200 px-3 py-1 text-xs text-gray-600 transition-colors hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-gray-200 disabled:hover:bg-transparent dark:border-gray-700 dark:text-gray-400 dark:hover:border-indigo-500/50 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-400 dark:disabled:hover:border-gray-700 dark:disabled:hover:bg-transparent"
                >
                    {{ $example }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($error)
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>{{ $error }}</span>
        </div>
    @endif

    @if ($hasResult)
        <div class="space-y-4">
            <div class="flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/50 p-4 text-sm text-indigo-900 dark:border-indigo-500/20 dark:bg-indigo-500/5 dark:text-indigo-300">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-500 dark:text-indigo-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
                </svg>
                <span>{{ $summary }}</span>
            </div>

            @if ($chartType !== 'table' && count($chartLabels) > 0)
                @php
                    $max = max($chartValues) ?: 1;
                    $total = array_sum($chartValues) ?: 1;
                    $palette = ['#4f46e5', '#f97316', '#10b981', '#ef4444', '#0ea5e9', '#a855f7', '#eab308'];
                @endphp

                @if ($chartType === 'pie')
                    @php
                        $offset = 0;
                        $stops = [];
                        foreach ($chartLabels as $i => $label) {
                            $value = $chartValues[$i];
                            $share = $value / $total * 100;
                            $color = $palette[$i % count($palette)];
                            $stops[] = "{$color} {$offset}% ".($offset + $share).'%';
                            $offset += $share;
                        }
                    @endphp
                    <div class="flex flex-wrap items-center gap-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div
                            class="h-40 w-40 shrink-0 rounded-full ring-4 ring-gray-50 dark:ring-gray-800"
                            style="background: conic-gradient({{ implode(', ', $stops) }});"
                        ></div>
                        <ul class="space-y-1.5 text-sm">
                            @foreach ($chartLabels as $i => $label)
                                <li class="flex items-center gap-2">
                                    <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $palette[$i % count($palette)] }};"></span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                    <span class="text-gray-400 dark:text-gray-500">— {{ $chartValues[$i] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="space-y-3 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        @foreach ($chartLabels as $i => $label)
                            <div class="flex items-center gap-3">
                                <span class="w-32 shrink-0 truncate text-sm text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                <div class="h-4 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                    <div
                                        class="h-full rounded-full bg-indigo-600 transition-all"
                                        style="width: {{ $chartValues[$i] / $max * 100 }}%;"
                                    ></div>
                                </div>
                                <span class="w-8 shrink-0 text-right text-sm font-medium text-gray-900 dark:text-gray-100">{{ $chartValues[$i] }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-800/50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Позиция</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Группа</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Статус</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Дней запаса</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Логист</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($rows as $row)
                                <tr wire:key="nlq-row-{{ $loop->index }}" class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $row['abc_group'] ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $row['status_badge'] }}">
                                            {{ $row['status_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $row['days_of_supply'] ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $row['logistician_label'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">Ничего не найдено по этому запросу.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
