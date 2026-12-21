<?php

namespace App\Http\Controllers\Api\Calendar;

use App\Contracts\Calendar\CalendarServiceInterface;
use App\Http\Controllers\Controller;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CalendarServiceInterface $calendarService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;
        $events = $this->calendarService->getEvents(
            $request->user()->id,
            $periodId,
            $request->query('start_date'),
            $request->query('end_date')
        );

        return $this->successResponse($events);
    }
}
