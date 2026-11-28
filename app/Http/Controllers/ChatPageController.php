<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\ChatListRequest;
use Illuminate\View\View;

class ChatPageController extends Controller
{
    /**
     * The Chat page: one conversation per task discussion the account may read. Data comes from the chat API.
     */
    public function __invoke(ChatListRequest $request): View
    {
        return view('chats.index', [
            'config' => [
                'user' => ['id' => $request->user()->id],
                'poll_seconds' => 10,
                'urls' => [
                    'chats' => route('api.chats.index'),
                    'tasks' => route('api.tasks.index'),
                    'tasklist' => route('tasks.index'),
                ],
            ],
        ]);
    }
}
