<?php

namespace App\Enums;

/**
 * Матрица статусов по Days_of_Supply (п.3.2 ТЗ).
 */
enum StockStatus: string
{
    case Urgent = 'urgent'; // СРОЧНО
    case OrderNow = 'order_now'; // ЗАКАЗАТЬ СЕЙЧАС
    case Prepare = 'prepare'; // ПОДГОТОВИТЬ
    case CanWait = 'can_wait'; // МОЖНО ПОДОЖДАТЬ
    case ManualReview = 'manual_review'; // РУЧНОЙ КОНТРОЛЬ
    case ManualOnly = 'manual_only'; // НЕ ЗАКУПАТЬ (MANUAL_ONLY)
    case NoConsumption = 'no_consumption'; // НЕТ РАСХОДА (прогноз = 0, считать нечего)

    public function label(): string
    {
        return match ($this) {
            self::Urgent => 'СРОЧНО',
            self::OrderNow => 'ЗАКАЗАТЬ СЕЙЧАС',
            self::Prepare => 'ПОДГОТОВИТЬ',
            self::CanWait => 'МОЖНО ПОДОЖДАТЬ',
            self::ManualReview => 'РУЧНОЙ КОНТРОЛЬ',
            self::ManualOnly => 'НЕ ЗАКУПАТЬ',
            self::NoConsumption => 'НЕТ РАСХОДА',
        };
    }

    /**
     * Tailwind-классы бейджа статуса для дашборда сводки (со светлой/тёмной темой).
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Urgent => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
            self::OrderNow => 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',
            self::Prepare => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
            self::CanWait => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400',
            self::ManualReview => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
            self::ManualOnly => 'bg-gray-100 text-gray-700 dark:bg-gray-500/15 dark:text-gray-400',
            self::NoConsumption => 'bg-slate-100 text-slate-600 dark:bg-slate-500/15 dark:text-slate-400',
        };
    }

    /**
     * Однотонный акцентный цвет статуса — для индикаторов/значков карточек сводки.
     */
    public function accentClasses(): string
    {
        return match ($this) {
            self::Urgent => 'bg-red-500',
            self::OrderNow => 'bg-orange-500',
            self::Prepare => 'bg-amber-500',
            self::CanWait => 'bg-green-500',
            self::ManualReview => 'bg-blue-500',
            self::ManualOnly => 'bg-gray-400',
            self::NoConsumption => 'bg-slate-400',
        };
    }

    /**
     * Статусы, для которых запускается маршрутизатор логистов (п.4 ТЗ).
     *
     * Помимо СРОЧНО/ЗАКАЗАТЬ СЕЙЧАС, сюда включён и ПОДГОТОВИТЬ: строго по букве ТЗ
     * маршрутизация должна выбирать медленный канал (Валерий, 90 дней) для товаров
     * со статусом «ЗАКАЗАТЬ СЕЙЧАС», если запаса хватает пережить его срок доставки —
     * но по определению Days_of_Supply в статусе «ЗАКАЗАТЬ СЕЙЧАС» не превышает 90 дней,
     * поэтому это условие в узких рамках недостижимо. Включение ПОДГОТОВИТЬ даёт
     * ветке выбора Валерия реально работать для товаров с запасом 90–104 дня.
     */
    public function requiresLogisticsRouting(): bool
    {
        return in_array($this, [self::Urgent, self::OrderNow, self::Prepare], true);
    }
}
