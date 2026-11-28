<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Failed attempts allowed for one username from one IP before it must wait.
     */
    public const MAX_FAILED_ATTEMPTS = 5;

    /**
     * How long a username must wait after too many failed attempts, in seconds.
     */
    public const LOCKOUT_SECONDS = 30;

    /**
     * Session key holding the Unix time the login form may be sent again.
     */
    public const RETRY_AT_SESSION_KEY = 'login_retry_at';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Log in with the username and password. Only failed attempts count: after MAX_FAILED_ATTEMPTS failures for this
     * username from this IP it must wait LOCKOUT_SECONDS, and a successful login clears the count.
     *
     * @throws ValidationException When the credentials are wrong or the username must still wait.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotLockedOut();

        if (! Auth::attempt($this->only('username', 'password'))) {
            RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_FAILED_ATTEMPTS)) {
                $this->lockedOut();
            }

            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }

        RateLimiter::clear($this->throttleKey());
        $this->session()->forget(self::RETRY_AT_SESSION_KEY);
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotLockedOut(): void
    {
        if (RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_FAILED_ATTEMPTS)) {
            $this->lockedOut();
        }
    }

    /**
     * Refuse the attempt, telling the form when it may be sent again.
     *
     * @throws ValidationException
     */
    private function lockedOut(): never
    {
        $seconds = max(1, RateLimiter::availableIn($this->throttleKey()));

        $this->session()->put(self::RETRY_AT_SESSION_KEY, now()->addSeconds($seconds)->getTimestamp());

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Failed attempts are counted per username and IP, so others on the same network are not locked out.
     */
    private function throttleKey(): string
    {
        return 'login:'.Str::transliterate(Str::lower((string) $this->input('username'))).'|'.$this->ip();
    }
}
