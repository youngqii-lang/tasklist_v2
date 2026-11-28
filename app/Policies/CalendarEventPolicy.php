<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\CalendarEvent;
use App\Models\Permission;

class CalendarEventPolicy
{
    /**
     * Admin and Managers create agendas for every division, a Supervisor internal agendas for their own division;
     * Staff and Freelance only read the calendar. What a Supervisor may choose is checked by the form request.
     */
    public function create(Account $user): bool
    {
        return $user->is_active
            && $user->hasPermission(Permission::CALENDAR_MANAGE)
            && ($user->isAdmin() || $user->isManager() || ($user->isSupervisor() && $user->division_id !== null));
    }

    public function update(Account $user, CalendarEvent $calendarEvent): bool
    {
        return $calendarEvent->manageableBy($user);
    }

    public function delete(Account $user, CalendarEvent $calendarEvent): bool
    {
        return $calendarEvent->manageableBy($user);
    }
}
