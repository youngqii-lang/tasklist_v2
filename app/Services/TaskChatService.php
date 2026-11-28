<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Account;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\TaskComment;
use App\Models\TaskCommentRead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;

/**
 * The task discussions shown as chats: one conversation per task, readable by those who take part in it.
 */
class TaskChatService
{
    /**
     * At most this many conversations are listed, newest first.
     */
    public const MAX_CONVERSATIONS = 200;

    /**
     * The tasks listed as conversations, each with its latest comment in lastComment (or null) and the account's
     * unread count in unread_count. Tasks with the newest message come first, then tasks without messages, newest
     * first.
     *
     * Every unfinished task whose discussion the account may read is listed, so a conversation can start before its
     * first message. Admin and Managers read every task, so without a search they only get the tasks that already
     * have messages or that they created or are PIC of; a search finds any of them. Done tasks are left out: their
     * discussion stays readable in the task's Komentar tab. Contents are encrypted, so a search matches the title only.
     *
     * @return Collection<int, Task>
     */
    public function conversations(Account $account, ?string $search = null): Collection
    {
        $narrowed = ! $search && ($account->isAdmin() || $account->isManager());

        $tasks = Task::query()
            ->discussionVisibleTo($account)
            ->with('division')
            ->where('status', '<>', TaskStatus::Done->value)
            ->addSelect(['last_comment_id' => TaskComment::query()
                ->select('id')
                ->whereColumn('task_comments.task_id', 'tasks.id')
                ->orderByDesc('id')
                ->limit(1)])
            ->when($search, fn (Builder $query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($narrowed, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('comments')
                ->orWhere('creator_id', $account->id)
                ->orWhereIn('id', TaskAssignment::query()->select('task_id')->where('account_id', $account->id))))
            ->orderByRaw('last_comment_id is null')
            ->orderByDesc('last_comment_id')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(self::MAX_CONVERSATIONS)
            ->get();

        $lastComments = TaskComment::query()
            ->with('author')
            ->whereIn('id', $tasks->pluck('last_comment_id')->filter()->all())
            ->get()
            ->keyBy('id');
        $unread = $this->unreadCounts($account, $tasks->modelKeys());

        return $tasks->each(function (Task $task) use ($lastComments, $unread) {
            $task->setRelation('lastComment', $lastComments->get($task->getAttributes()['last_comment_id'] ?? 0));
            $task->setAttribute('unread_count', $unread[$task->id] ?? 0);
        });
    }

    /**
     * Comments written by others after the account last read each task's discussion, keyed by task id. Only tasks
     * whose discussion the account may read are counted; without task ids every such task is.
     *
     * @param  array<int, int>|null  $taskIds
     * @return array<int, int>
     */
    public function unreadCounts(Account $account, ?array $taskIds = null): array
    {
        if ($taskIds === []) {
            return [];
        }

        return TaskComment::query()
            ->leftJoin('task_comment_reads as reads', fn (JoinClause $join) => $join
                ->on('reads.task_id', '=', 'task_comments.task_id')
                ->where('reads.account_id', '=', $account->id))
            ->where('task_comments.author_id', '<>', $account->id)
            ->whereRaw('task_comments.id > coalesce(reads.last_read_comment_id, 0)')
            ->whereIn('task_comments.task_id', Task::query()->discussionVisibleTo($account)->select('id'))
            ->when($taskIds !== null, fn (Builder $query) => $query->whereIn('task_comments.task_id', $taskIds))
            ->groupBy('task_comments.task_id')
            ->selectRaw('task_comments.task_id as task_id, count(*) as unread')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row) => [(int) $row->task_id => (int) $row->unread])
            ->all();
    }

    /**
     * Every unread comment of the account across its conversations.
     */
    public function totalUnread(Account $account): int
    {
        return array_sum($this->unreadCounts($account));
    }

    /**
     * Mark the task's discussion as read up to its latest comment.
     */
    public function markRead(Task $task, Account $account): void
    {
        TaskCommentRead::updateOrCreate(
            ['task_id' => $task->id, 'account_id' => $account->id],
            ['last_read_comment_id' => TaskComment::query()->where('task_id', $task->id)->max('id'), 'read_at' => now()],
        );
    }
}
