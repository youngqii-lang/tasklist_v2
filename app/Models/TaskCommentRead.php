<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How far an account has read the discussion of a task.
 */
#[Fillable(['task_id', 'account_id', 'last_read_comment_id', 'read_at'])]
class TaskCommentRead extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function lastReadComment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'last_read_comment_id');
    }
}
