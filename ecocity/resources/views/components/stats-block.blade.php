@props(['stats'])

<section class="mb-3" aria-label="EcoCity в цифрах">
    <h2 class="mb-2">EcoCity в цифрах</h2>
    <div class="grid-4">
        <div class="card">
            <div class="stat-value">{{ $stats['volunteers'] }}</div>
            <div class="text-muted mt-1">Активных волонтёров</div>
        </div>
        <div class="card">
            <div class="stat-value">{{ $stats['teams'] }}</div>
            <div class="text-muted mt-1">Действующих команд</div>
        </div>
        <div class="card">
            <div class="stat-value">{{ $stats['completed_events'] }}</div>
            <div class="text-muted mt-1">Завершённых мероприятий</div>
        </div>
        <div class="card">
            <div class="stat-value">{{ $stats['attended_volunteers'] }}</div>
            <div class="text-muted mt-1">Участий волонтёров</div>
        </div>
    </div>
</section>
