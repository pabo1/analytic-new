<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Дашборд сводки</h1>
            <p class="mt-1 text-sm text-gray-500">
                @if ($latestDate)
                    Расчёт от {{ \Illuminate\Support\Carbon::parse($latestDate)->format('d.m.Y') }}
                @else
                    Расчёт ещё не запускался — выполните <code class="rounded bg-gray-100 px-1 py-0.5">php artisan forecast:calculate</code>
                @endif
            </p>
        </div>

        <select
            wire:model.live="status"
            class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >
            <option value="">Все статусы</option>
            @foreach ($statuses as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </select>
    </div>

    @if ($latestDate)
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($statuses as $case)
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <p class="text-xs font-medium text-gray-500">{{ $case->label() }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $statusCounts[$case->value] ?? 0 }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ($logisticians as $logistician)
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <p class="text-xs font-medium text-gray-500">{{ $logistician->label() }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">
                        {{ $logisticianCounts[$logistician->value] ?? 0 }}
                        <span class="text-sm font-normal text-gray-500">мест заказа</span>
                    </p>
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Позиция</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Группа</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Статус</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Дней запаса</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">D_final</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Логист</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($results as $result)
                        <tr wire:key="result-{{ $result->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $result->product->name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $result->product->abc_group ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $result->status->badgeClasses() }}">
                                    {{ $result->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ $result->days_of_supply ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ $result->d_final ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $result->logistician?->label() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">Нет позиций с выбранным статусом.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center text-gray-500">
            Нет данных расчёта.
        </div>
    @endif
</div>
