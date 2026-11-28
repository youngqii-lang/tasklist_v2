<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CalendarEvent;
use App\Models\Division;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CalendarEventService
{
    /**
     * Choices for the agenda form: the divisions the account may organise and target (every division for Admin and
     * Managers, their own for a Supervisor) and whether it may make a shared agenda.
     *
     * @return array{divisions: array<int, array{id: int, code_division: string, name: string}>, can_share: bool}
     */
    public function options(Account $account): array
    {
        $acrossDivisions = $account->isAdmin() || $account->isManager();

        return [
            'divisions' => Division::query()
                ->unless($acrossDivisions, fn (Builder $query) => $query->whereKey($account->division_id ?? 0))
                ->orderBy('name')
                ->get(['id', 'code_division', 'name'])
                ->map(fn (Division $division) => $division->only(['id', 'code_division', 'name']))
                ->all(),
            'can_share' => $acrossDivisions,
        ];
    }

    /**
     * @param  array<string, mixed>  $data  Validated agenda form.
     */
    public function create(Account $creator, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($creator, $data) {
            $event = CalendarEvent::create([...$this->attributes($data), 'creator_id' => $creator->id]);
            $event->targetDivisions()->sync($this->targets($data));

            return $event->load(['division', 'targetDivisions']);
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated agenda form.
     */
    public function update(CalendarEvent $event, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($event, $data) {
            $event->update($this->attributes($data));
            $event->targetDivisions()->sync($this->targets($data));

            return $event->load(['division', 'targetDivisions']);
        });
    }

    /**
     * Soft delete: the agenda leaves the Calendar and Timeline but stays stored.
     */
    public function delete(CalendarEvent $event): void
    {
        $event->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $hasEnd = ! empty($data['end_date']);

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'division_id' => $data['division_id'],
            'is_shared' => (bool) $data['is_shared'],
            'start_at' => "{$data['start_date']} {$data['start_time']}:00",
            'end_at' => $hasEnd ? "{$data['end_date']} {$data['end_time']}:00" : null,
        ];
    }

    /**
     * A shared agenda has no target divisions; an internal one keeps the chosen ones.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function targets(array $data): array
    {
        return $data['is_shared'] ? [] : array_values(array_unique(array_map('intval', $data['target_division_ids'] ?? [])));
    }
}
