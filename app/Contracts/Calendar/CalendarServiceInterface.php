<?php

namespace App\Contracts\Calendar;

interface CalendarServiceInterface
{
    public function getEvents(int $userId, ?int $periodId = null, ?string $startDate = null, ?string $endDate = null): array;
}
