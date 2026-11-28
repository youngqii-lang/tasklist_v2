<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatListRequest;
use App\Http\Resources\ChatConversationResource;
use App\Models\Task;
use App\Services\TaskChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChatController extends Controller
{
    public function __construct(private TaskChatService $chats) {}

    public function index(ChatListRequest $request): AnonymousResourceCollection
    {
        return ChatConversationResource::collection($this->chats->conversations($request->user(), $request->validated('search')));
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['data' => ['total' => $this->chats->totalUnread($request->user())]]);
    }

    public function markRead(Request $request, Task $task): JsonResponse
    {
        $this->chats->markRead($task, $request->user());

        return response()->json(['data' => ['unread_count' => 0]]);
    }
}
