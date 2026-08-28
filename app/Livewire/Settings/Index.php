<?php

namespace App\Livewire\Settings;

use App\Models\SysSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Настройки — Автозаказ iiko'])]
class Index extends Component
{
    public const array GROUP_LABELS = [
        'abc' => 'ABC-анализ и целевые запасы',
        'logistics' => 'Матрица логистики и горизонты планирования',
        'scenario' => 'Сценарии расчёта расхода',
    ];

    /**
     * @var array<int, string>
     */
    public array $values = [];

    public bool $saved = false;

    public function mount(): void
    {
        $this->loadValues();
    }

    /**
     * Откатить несохранённые правки в форме — перечитать значения из БД.
     */
    public function discardChanges(): void
    {
        $this->resetErrorBag();
        $this->loadValues();
    }

    public function save(): void
    {
        $this->saved = false;

        /** @var Collection<int, SysSetting> $settings */
        $settings = SysSetting::query()->get()->keyBy('id');

        $rules = [];
        foreach (array_keys($this->values) as $id) {
            $rules["values.{$id}"] = match ($settings->get($id)?->type) {
                'integer' => ['required', 'integer'],
                'float' => ['required', 'numeric'],
                'boolean' => ['required', 'in:0,1'],
                default => ['required', 'string', 'max:255'],
            };
        }

        $this->validate($rules);

        foreach ($this->values as $id => $value) {
            $setting = $settings->get($id);

            if ($setting && (string) $setting->value !== (string) $value) {
                $setting->update(['value' => (string) $value]);
            }
        }

        $this->loadValues();
        $this->saved = true;
    }

    public function render(): View
    {
        $groups = SysSetting::query()
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        return view('livewire.settings.index', [
            'groups' => $groups,
        ]);
    }

    private function loadValues(): void
    {
        $this->values = SysSetting::query()
            ->get(['id', 'value'])
            ->mapWithKeys(fn (SysSetting $setting) => [$setting->id => $setting->value])
            ->toArray();
    }
}
