<?php

namespace App\Enums;

enum PreferredTime: string
{
    case WeekdaysMorning = 'weekdays_morning';
    case WeekdaysEvening = 'weekdays_evening';
    case WeekendsMorning = 'weekends_morning';
    case WeekendsAfternoon = 'weekends_afternoon';

    public function label(): string
    {
        return match ($this) {
            self::WeekdaysMorning => 'Будни, утро',
            self::WeekdaysEvening => 'Будни, вечер',
            self::WeekendsMorning => 'Выходные, утро',
            self::WeekendsAfternoon => 'Выходные, день',
        };
    }
}
