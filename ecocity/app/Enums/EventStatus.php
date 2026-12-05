<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case RegistrationClosed = 'registration_closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Черновик',
            self::RegistrationOpen => 'Регистрация открыта',
            self::RegistrationClosed => 'Регистрация закрыта',
            self::Completed => 'Завершено',
            self::Cancelled => 'Отменено',
        };
    }
}
