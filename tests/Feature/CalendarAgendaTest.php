<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CalendarEvent;
use App\Models\Division;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarAgendaTest extends TestCase
{
    use RefreshDatabase;

    protected Division $division;

    protected Division $otherDivision;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));

        $this->division = Division::factory()->create(['name' => 'Creative']);
        $this->otherDivision = Division::factory()->create(['name' => 'Sales']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function agendaPayload(array $overrides = []): array
    {
        return [
            'title' => 'Rapat bulanan',
            'description' => 'Evaluasi bulan November.',
            'start_date' => '2026-12-03',
            'start_time' => '09:00',
            'end_date' => '2026-12-03',
            'end_time' => '11:30',
            'division_id' => $this->division->id,
            'is_shared' => false,
            'target_division_ids' => [$this->division->id],
            ...$overrides,
        ];
    }

    public function test_the_tasklist_page_offers_create_agenda_only_to_admin_manager_and_supervisor(): void
    {
        $allowed = [
            Account::factory()->admin()->withoutDivision()->create(),
            Account::factory()->manager()->for($this->division)->create(),
            Account::factory()->supervisor()->for($this->division)->create(),
        ];

        foreach ($allowed as $account) {
            $this->actingAs($account)->get(route('tasks.index'))
                ->assertOk()
                ->assertViewHas('config', fn (array $config) => $config['can_create_agenda'] === true);
        }

        foreach ([Account::factory()->employee(), Account::factory()->freelance()] as $factory) {
            $account = $factory->for($this->division)->create();

            $this->actingAs($account)->get(route('tasks.index'))
                ->assertOk()
                ->assertViewHas('config', fn (array $config) => $config['can_create_agenda'] === false);
            $this->actingAs($account)->postJson(route('api.calendar-events.store'), $this->agendaPayload())->assertForbidden();
        }
    }

    public function test_manager_creates_a_shared_agenda_with_times(): void
    {
        $manager = Account::factory()->manager()->for($this->division)->create();

        $this->actingAs($manager)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['is_shared' => true, 'target_division_ids' => []]))
            ->assertCreated()
            ->assertJsonPath('data.title', 'Rapat bulanan')
            ->assertJsonPath('data.is_shared', true)
            ->assertJsonPath('data.start_date', '2026-12-03')
            ->assertJsonPath('data.start_time', '09:00')
            ->assertJsonPath('data.end_time', '11:30')
            ->assertJsonPath('data.target_divisions', [])
            ->assertJsonPath('data.can_edit', true);

        $event = CalendarEvent::sole();
        $this->assertSame($manager->id, $event->creator_id);
        $this->assertSame('2026-12-03 09:00:00', $event->start_at->toDateTimeString());
    }

    public function test_the_start_time_is_required_and_the_end_cannot_come_before_the_start(): void
    {
        $admin = Account::factory()->admin()->withoutDivision()->create();

        $this->actingAs($admin)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['start_time' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time');

        $this->actingAs($admin)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['end_time' => '08:00']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time' => 'Waktu selesai tidak boleh sebelum waktu mulai.']);

        $this->actingAs($admin)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['end_date' => null, 'end_time' => null]))
            ->assertCreated()
            ->assertJsonPath('data.end_date', null);
    }

    public function test_an_internal_agenda_needs_target_divisions(): void
    {
        $admin = Account::factory()->admin()->withoutDivision()->create();

        $this->actingAs($admin)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['target_division_ids' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_division_ids');
    }

    public function test_a_supervisor_only_makes_internal_agendas_of_their_own_division(): void
    {
        $supervisor = Account::factory()->supervisor()->for($this->division)->create();

        $this->actingAs($supervisor)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['is_shared' => true]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_shared');

        $this->actingAs($supervisor)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['target_division_ids' => [$this->division->id, $this->otherDivision->id]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_division_ids');

        $this->actingAs($supervisor)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload(['division_id' => $this->otherDivision->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('division_id');

        $this->actingAs($supervisor)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload())
            ->assertCreated()
            ->assertJsonPath('data.target_divisions.*.name', ['Creative']);

        $this->actingAs($supervisor)
            ->getJson(route('api.calendar-events.options'))
            ->assertOk()
            ->assertJsonPath('data.can_share', false)
            ->assertJsonPath('data.divisions.*.name', ['Creative']);
    }

    public function test_an_internal_agenda_stays_hidden_from_other_divisions_but_its_creator_sees_it(): void
    {
        $manager = Account::factory()->manager()->for($this->otherDivision)->create();
        $outsider = Account::factory()->employee()->for($this->otherDivision)->create();
        $member = Account::factory()->employee()->for($this->division)->create();

        $this->actingAs($manager)
            ->postJson(route('api.calendar-events.store'), $this->agendaPayload())
            ->assertCreated();

        $titles = fn (Account $account) => $this->actingAs($account)
            ->getJson(route('api.tasks.calendar', ['month' => '2026-12']))
            ->assertOk()
            ->json('data.events.*.title');

        $this->assertSame(['Rapat bulanan'], $titles($member));
        $this->assertSame(['Rapat bulanan'], $titles($manager));
        $this->assertSame([], $titles($outsider));
    }

    public function test_agendas_can_be_edited_and_deleted_only_by_who_manages_them(): void
    {
        $supervisor = Account::factory()->supervisor()->for($this->division)->create();
        $otherSupervisor = Account::factory()->supervisor()->for($this->otherDivision)->create();
        $event = CalendarEvent::factory()->internalTo($this->division)->create(['creator_id' => $supervisor->id]);

        $this->actingAs($otherSupervisor)
            ->patchJson(route('api.calendar-events.update', $event), $this->agendaPayload(['title' => 'Diubah']))
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->patchJson(route('api.calendar-events.update', $event), $this->agendaPayload(['title' => 'Rapat dipindah', 'start_time' => '13:00', 'end_time' => '14:00']))
            ->assertOk()
            ->assertJsonPath('data.title', 'Rapat dipindah')
            ->assertJsonPath('data.start_time', '13:00');

        $this->actingAs($otherSupervisor)->deleteJson(route('api.calendar-events.destroy', $event))->assertForbidden();

        $this->actingAs($supervisor)->deleteJson(route('api.calendar-events.destroy', $event))->assertOk();
        $this->assertSoftDeleted($event);
    }
}
