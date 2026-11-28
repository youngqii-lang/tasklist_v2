<?php

namespace App\Http\Resources;

use App\Models\TaskComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * One task's discussion in the chat list: the task, a preview of its latest message (null before the first one), and
 * the number of messages the account has not read yet.
 */
class ChatConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TaskComment|null $last */
        $last = $this->resource->getRelation('lastComment');

        return [
            'task' => [
                'id' => $this->id,
                'title' => $this->title,
                'status' => $this->status->value,
                'status_label' => $this->status->label(),
                'division' => $this->division?->name,
            ],
            'last_message' => $last === null ? null : [
                'id' => $last->id,
                'preview' => Str::limit($last->content, 80),
                'author' => $last->author?->fullname,
                'is_mine' => $last->author_id === $request->user()->id,
                'created_at' => $last->created_at?->toIso8601ZuluString(),
            ],
            'unread_count' => (int) ($this->resource->getAttributes()['unread_count'] ?? 0),
            'can_comment' => $this->resource->acceptsCommentFrom($request->user()),
        ];
    }
}
