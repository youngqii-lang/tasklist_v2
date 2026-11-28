<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Account;
use App\Models\Division;
use App\Models\Task;
use App\Models\TaskComment;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TaskChatTest extends TestCase
{
    use RefreshDatabase;

    protected Division $division;

    protected Account $manager;

    protected Account $pic;

    protected Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $this->division = Division::factory()->create(['name' => 'Creative']);
        $this->manager = Account::factory()->manager()->for($this->division)->create();
        $this->pic = Account::factory()->employee()->for($this->division)->create();
        $this->task = Task::factory()->for($this->division)->withPics($this->pic)->create([
            'title' => 'Desain feed',
            'creator_id' => $this->manager->id,
            'status' => TaskStatus::Todo,
        ]);
    }

    protected function comment(Account $author, string $content, ?Task $task = null): TestResponse
    {
        return $this->actingAs($author)->postJson(route('api.tasks.comments.store', $task ?? $this->task), [
            'content' => $content,
            'client_request_id' => (string) Str::uuid(),
        ]);
    }

    public function test_comment_contents_are_stored_encrypted_and_read_back_as_text(): void
    {
        $this->comment($this->manager, 'Rahasia tim kreatif')->assertCreated()->assertJsonPath('data.content', 'Rahasia tim kreatif');

        $stored = DB::table('task_comments')->value('content');
        $this->assertNotSame('Rahasia tim kreatif', $stored);
        $this->assertStringNotContainsString('Rahasia', $stored);
        $this->assertSame('Rahasia tim kreatif', TaskComment::sole()->content);

        $this->actingAs($this->pic)->getJson(route('api.tasks.comments.index', $this->task))
            ->assertOk()
            ->assertJsonPath('data.0.content', 'Rahasia tim kreatif');
    }

    public function test_only_accounts_involved_in_the_task_can_read_its_discussion(): void
    {
        $this->comment($this->manager, 'Halo')->assertCreated();
        $outsider = Account::factory()->employee()->for(Division::factory())->create();
        $colleague = Account::factory()->employee()->for($this->division)->create();

        foreach ([$outsider, $colleague] as $account) {
            $this->actingAs($account)->getJson(route('api.tasks.show', $this->task))
                ->assertOk()
                ->assertJsonPath('data.can_view_comments', false);
            $this->actingAs($account)->getJson(route('api.tasks.comments.index', $this->task))->assertForbidden();
            $this->comment($account, 'Boleh ikut?')->assertForbidden();
        }

        $this->actingAs($this->pic)->getJson(route('api.tasks.show', $this->task))->assertJsonPath('data.can_view_comments', true);
    }

    public function test_a_released_pic_keeps_reading_but_can_no_longer_write(): void
    {
        $this->comment($this->pic, 'Sudah saya mulai')->assertCreated();
        $replacement = Account::factory()->employee()->for($this->division)->create();

        $this->actingAs($this->manager)
            ->patchJson(route('api.tasks.assign', $this->task), ['version' => $this->task->refresh()->version, 'pic_ids' => [$replacement->id]])
            ->assertOk();

        $this->actingAs($this->pic)->getJson(route('api.tasks.comments.index', $this->task))
            ->assertOk()
            ->assertJsonPath('data.0.content', 'Sudah saya mulai');
        $this->comment($this->pic, 'Masih bisa?')->assertForbidden();
        $this->comment($replacement, 'Saya lanjutkan')->assertCreated();
    }

    public function test_the_supervisor_of_a_collaborating_division_and_the_creator_take_part(): void
    {
        $sales = Division::factory()->create();
        $salesSupervisor = Account::factory()->supervisor()->for($sales)->create();
        $creator = Account::factory()->supervisor()->for($this->division)->create();
        $task = Task::factory()->for($this->division)->create(['creator_id' => $creator->id, 'status' => TaskStatus::Todo]);
        $task->collaboratingDivisions()->attach($sales->id);

        $this->comment($salesSupervisor, 'Sales ikut', $task)->assertCreated();
        $this->comment($creator, 'Siap', $task)->assertCreated();
    }

    public function test_unread_comments_are_counted_per_account_and_cleared_when_read(): void
    {
        $this->comment($this->manager, 'Tolong cek brief')->assertCreated();
        $this->comment($this->manager, 'Deadline jam 5')->assertCreated();
        $this->comment($this->pic, 'Siap')->assertCreated();

        $this->actingAs($this->pic)->getJson(route('api.chats.unread'))->assertOk()->assertJsonPath('data.total', 2);
        $this->actingAs($this->manager)->getJson(route('api.chats.unread'))->assertOk()->assertJsonPath('data.total', 1);

        $this->actingAs($this->pic)->getJson(route('api.tasks.index'))
            ->assertOk()
            ->assertJsonPath('data.0.unread_comments_count', 2);

        $this->actingAs($this->pic)->postJson(route('api.tasks.comments.read', $this->task))->assertOk();

        $this->actingAs($this->pic)->getJson(route('api.chats.unread'))->assertJsonPath('data.total', 0);
        $this->actingAs($this->pic)->getJson(route('api.tasks.index'))->assertJsonPath('data.0.unread_comments_count', 0);
        $this->assertDatabaseHas('task_comment_reads', [
            'task_id' => $this->task->id,
            'account_id' => $this->pic->id,
            'last_read_comment_id' => TaskComment::max('id'),
        ]);
    }

    public function test_the_chat_list_holds_one_conversation_per_readable_task_newest_first(): void
    {
        $other = Task::factory()->for($this->division)->withPics($this->pic)->create(['title' => 'Video promo', 'creator_id' => $this->manager->id, 'status' => TaskStatus::Todo]);
        $hidden = Task::factory()->for(Division::factory())->create(['title' => 'Rahasia divisi lain', 'status' => TaskStatus::Todo]);
        $this->comment($this->manager, 'Pesan lama')->assertCreated();
        $this->comment($this->manager, 'Pesan pertama video', $other)->assertCreated();
        $this->comment($this->pic, 'Pesan terbaru desain')->assertCreated();
        $this->comment($this->manager, 'Tidak terlihat', $hidden)->assertCreated();

        $this->actingAs($this->pic)->getJson(route('api.chats.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.task.title', 'Desain feed')
            ->assertJsonPath('data.0.last_message.preview', 'Pesan terbaru desain')
            ->assertJsonPath('data.0.last_message.is_mine', true)
            ->assertJsonPath('data.0.unread_count', 1)
            ->assertJsonPath('data.1.task.title', 'Video promo')
            ->assertJsonPath('data.1.unread_count', 1);

        $this->actingAs($this->pic)->getJson(route('api.chats.index', ['search' => 'video']))
            ->assertOk()
            ->assertJsonPath('data.*.task.title', ['Video promo']);
    }

    public function test_tasks_without_messages_are_listed_after_the_conversations_and_done_tasks_are_left_out(): void
    {
        $quiet = Task::factory()->for($this->division)->withPics($this->pic)->create(['title' => 'Belum dibahas', 'status' => TaskStatus::Backlog]);
        Task::factory()->for($this->division)->withPics($this->pic)->create(['title' => 'Sudah selesai', 'status' => TaskStatus::Done]);
        $this->comment($this->manager, 'Halo')->assertCreated();

        $this->actingAs($this->pic)->getJson(route('api.chats.index'))
            ->assertOk()
            ->assertJsonPath('data.*.task.title', ['Desain feed', 'Belum dibahas'])
            ->assertJsonPath('data.1.last_message', null)
            ->assertJsonPath('data.1.can_comment', true);

        $this->comment($this->pic, 'Saya mulai dari sini', $quiet)->assertCreated();
    }

    public function test_admin_and_managers_list_only_tasks_with_messages_or_that_involve_them_unless_they_search(): void
    {
        $otherManager = Account::factory()->manager()->for(Division::factory())->create();
        Task::factory()->for($this->division)->create(['title' => 'Tugas sepi', 'status' => TaskStatus::Todo]);
        $discussed = Task::factory()->for($this->division)->create(['title' => 'Tugas ramai', 'status' => TaskStatus::Todo]);
        $this->comment($this->pic, 'Ada pertanyaan')->assertCreated();
        $this->comment($this->manager, 'Dibahas', $discussed)->assertCreated();

        $this->actingAs($otherManager)->getJson(route('api.chats.index'))
            ->assertOk()
            ->assertJsonPath('data.*.task.title', ['Tugas ramai', 'Desain feed']);

        $this->actingAs($otherManager)->getJson(route('api.chats.index', ['search' => 'sepi']))
            ->assertOk()
            ->assertJsonPath('data.*.task.title', ['Tugas sepi']);
    }

    public function test_the_chat_page_opens_for_every_active_account(): void
    {
        $this->actingAs($this->pic)->get(route('chats.index'))->assertOk()->assertSee('chatPage(', false);
    }
}
