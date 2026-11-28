<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Task;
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
     * The latest comment of every task whose discussion the account may read and that has at least one comment, newest
     * first, each with its task and the account's unread count in unread_count. Contents are encrypted, so a search
     * matches the task title only.
     *
     * @return Collection<int, TaskComment>
     */
    public function conversations(Account $account, ?string $search = null): Collection
    {
        $latestIds = TaskComment::query()
            ->selectRaw('max(id)')
            ->whereIn('task_id', Task::query()->discussionVisibleTo($account)->select('id'))
            ->groupBy('task_id');

        $latest = TaskComment::query()
            ->with(['author', 'task.division'])
            ->whereIn('id', $latestIds)
            ->when($search, fn (Builder $query, string $search) => $query
                ->whereHas('task', fn (Builder $query) => $query->where('title', 'like', "%{$search}%")))
            ->orderByDesc('id')
            ->limit(self::MAX_CONVERSATIONS)
            ->get();

        $unread = $this->unreadCounts($account, $latest->pluck('task_id')->all());

        return $latest->each(fn (TaskComment $comment) => $comment->setAttribute('unread_count', $unread[$comment->task_id] ?? 0));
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
