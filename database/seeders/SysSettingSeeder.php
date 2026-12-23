<?php

namespace Database\Seeders;

use App\Models\SysSetting;
use Illuminate\Database\Seeder;

class SysSettingSeeder extends Seeder
{
    /**
     * Значения по умолчанию из ТЗ "Модуль автозаказа и выбора логистики на базе iiko".
     */
    public function run(): void
    {
        $settings = [
            // 2.1. ABC-анализ и целевые запасы
            ['key' => 'abc_target_days_a', 'value' => '90', 'type' => 'integer', 'group' => 'abc', 'label' => 'Целевой запас, группа A (Критические)', 'description' => 'Дней запаса для номенклатуры группы A.'],
            ['key' => 'abc_target_days_b', 'value' => '75', 'type' => 'integer', 'group' => 'abc', 'label' => 'Целевой запас, группа B (Важные)', 'description' => 'Дней запаса для номенклатуры группы B.'],
            ['key' => 'abc_target_days_c', 'value' => '60', 'type' => 'integer', 'group' => 'abc', 'label' => 'Целевой запас, группа C (Вспомогательные)', 'description' => 'Дней запаса для номенклатуры группы C.'],

            // 2.2. Матрица логистики и горизонты планирования
            ['key' => 'horizon_prepare_order_days', 'value' => '14', 'type' => 'integer', 'group' => 'logistics', 'label' => 'Горизонт «Подготовить заказ», дней', 'description' => 'За сколько дней до фактической даты заказа начинать подготовку.'],
            ['key' => 'stress_check_delay_days', 'value' => '14', 'type' => 'integer', 'group' => 'logistics', 'label' => 'Задержка для стресс-проверки, дней', 'description' => 'Дополнительный срок сверх обычной доставки для оценки рисков.'],
            ['key' => 'logistician_1_name', 'value' => 'Оля', 'type' => 'string', 'group' => 'logistics', 'label' => 'Логист 1', 'description' => 'Быстрый канал доставки.'],
            ['key' => 'logistician_1_delivery_days', 'value' => '62', 'type' => 'integer', 'group' => 'logistics', 'label' => 'Логист 1 (Оля), срок доставки, дней', 'description' => 'Минимальный срок доставки — приоритет для группы A и статуса СРОЧНО.'],
            ['key' => 'logistician_2_name', 'value' => 'Валерий', 'type' => 'string', 'group' => 'logistics', 'label' => 'Логист 2', 'description' => 'Медленный, потенциально более дешёвый канал.'],
            ['key' => 'logistician_2_delivery_days', 'value' => '90', 'type' => 'integer', 'group' => 'logistics', 'label' => 'Логист 2 (Валерий), срок доставки, дней', 'description' => 'Используется, если запас позволяет отложить поставку.'],

            // 2.3. Сценарии расчёта расхода
            ['key' => 'weight_current_period', 'value' => '0.5', 'type' => 'float', 'group' => 'scenario', 'label' => 'Вес текущего периода', 'description' => 'Вес текущего периода при расчёте дневного расхода.'],
            ['key' => 'weight_last_full_month', 'value' => '0.5', 'type' => 'float', 'group' => 'scenario', 'label' => 'Вес последнего полного месяца', 'description' => 'Вес последнего полного месяца при расчёте дневного расхода.'],
            ['key' => 'active_scenario', 'value' => 'safe', 'type' => 'string', 'group' => 'scenario', 'label' => 'Активный сценарий', 'description' => 'minimal | base | safe | stress.'],
            ['key' => 'scenario_minimal_factor', 'value' => '0.90', 'type' => 'float', 'group' => 'scenario', 'label' => 'Коэффициент сценария «Минимальный»', 'description' => 'D_base = Базовый × коэффициент.'],
            ['key' => 'scenario_stress_factor', 'value' => '1.15', 'type' => 'float', 'group' => 'scenario', 'label' => 'Коэффициент сценария «Стресс»', 'description' => 'D_base = Безопасный × коэффициент.'],
            ['key' => 'seasonal_factor', 'value' => '1.10', 'type' => 'float', 'group' => 'scenario', 'label' => 'Сезонный коэффициент', 'description' => 'Повышающий коэффициент, применяемый к D_base после выбора сценария (например, 1.10 для роста спроса на 10%).'],
            ['key' => 'peak_period_factor', 'value' => '1.00', 'type' => 'float', 'group' => 'scenario', 'label' => 'Коэффициент пикового периода', 'description' => 'Множитель D_final = Сценарий × Коэффициент пикового периода × Сезонный коэффициент.'],
            ['key' => 'current_period_days', 'value' => '3', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней текущего периода', 'description' => 'Сколько дней набегает текущий расход. Обновляется при загрузке данных.'],
            ['key' => 'period_kind_istiklol_m1', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-1, Истиклол', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_istiklol_m1', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-1, Истиклол', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
            ['key' => 'period_kind_istiklol_m2', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-2, Истиклол', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_istiklol_m2', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-2, Истиклол', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
            ['key' => 'period_kind_siti_m1', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-1, Сити', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_siti_m1', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-1, Сити', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
            ['key' => 'period_kind_siti_m2', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-2, Сити', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_siti_m2', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-2, Сити', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
            ['key' => 'period_kind_zavodskaya_m1', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-1, Заводская', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_zavodskaya_m1', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-1, Заводская', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
            ['key' => 'period_kind_zavodskaya_m2', 'value' => 'normal', 'type' => 'string', 'group' => 'periods', 'label' => 'Тип периода М-2, Заводская', 'description' => 'normal — учитывать в прогнозе; excluded — исключить (закрытие, акция, открытие).'],
            ['key' => 'period_days_zavodskaya_m2', 'value' => '31', 'type' => 'integer', 'group' => 'periods', 'label' => 'Дней М-2, Заводская', 'description' => 'Календарных дней в периоде (для перевода расхода в «на день»).'],
        ];

        foreach ($settings as $setting) {
            SysSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
