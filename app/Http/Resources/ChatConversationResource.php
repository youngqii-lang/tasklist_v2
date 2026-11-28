<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * One task's discussion in the chat list, built from its latest comment: the task, a preview of that comment, and the
 * number of comments the account has not read yet.
 */
class ChatConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $task = $this->task;

        return [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status->value,
                'status_label' => $task->status->label(),
                'division' => $task->division?->name,
            ],
            'last_message' => [
                'id' => $this->id,
                'preview' => Str::limit($this->content, 80),
                'author' => $this->author?->fullname,
                'is_mine' => $this->author_id === $request->user()->id,
                'created_at' => $this->created_at?->toIso8601ZuluString(),
            ],
            'unread_count' => (int) ($this->resource->getAttributes()['unread_count'] ?? 0),
            'can_comment' => $task->acceptsCommentFrom($request->user()),
        ];
    }
}
