<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChatListRequest extends FormRequest
{
    /**
     * Every active account has a chat list; which conversations it holds is decided by TaskChatService.
     */
    public function authorize(): bool
    {
        return $this->user()->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
        ];
    }
}
