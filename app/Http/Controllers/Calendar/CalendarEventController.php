<?php

namespace App\Http\Controllers\Calendar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calendar\StoreCalendarEventRequest;
use App\Http\Requests\Calendar\UpdateCalendarEventRequest;
use App\Http\Resources\CalendarEventResource;
use App\Models\CalendarEvent;
use App\Services\CalendarEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarEventController extends Controller
{
    public function __construct(private CalendarEventService $events) {}

    public function options(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->events->options($request->user())]);
    }

    public function store(StoreCalendarEventRequest $request): JsonResponse
    {
        $event = $this->events->create($request->user(), $request->validated());

        return CalendarEventResource::make($event)
            ->additional(['message' => 'Agenda berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $calendarEvent): CalendarEventResource
    {
        $event = $this->events->update($calendarEvent, $request->validated());

        return CalendarEventResource::make($event)->additional(['message' => 'Agenda berhasil diperbarui.']);
    }

    public function destroy(CalendarEvent $calendarEvent): JsonResponse
    {
        $this->events->delete($calendarEvent);

        return response()->json(['message' => 'Agenda berhasil dihapus.']);
    }
}
