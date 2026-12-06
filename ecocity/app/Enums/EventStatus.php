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

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::RegistrationOpen, self::Cancelled],
            self::RegistrationOpen => [self::Draft, self::RegistrationClosed, self::Cancelled],
            self::RegistrationClosed => [self::RegistrationOpen, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
