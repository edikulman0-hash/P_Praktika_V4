<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\Events\EventStatusService;
use Illuminate\Console\Command;

class CloseExpiredEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Автоматически закрывает регистрацию на мероприятия, у которых истёк срок регистрации';

    public function handle(EventStatusService $statusService): int
    {
        $now = now();
        $closedCount = 0;

        $expiredEvents = Event::where('status', EventStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', $now)
            ->orderBy('id')
            ->get();

        foreach ($expiredEvents as $event) {
            try {
                $statusService->changeStatus(
                    null,
                    $event,
                    EventStatus::RegistrationClosed,
                    'Автоматическое закрытие по истечении срока регистрации',
                    null
                );
                $closedCount++;
            } catch (\Throwable $e) {
                $this->error("Ошибка при закрытии мероприятия #{$event->id}: {$e->getMessage()}");
            }
        }

        $this->info("Обработано мероприятий: {$closedCount}");

        return self::SUCCESS;
    }
}
