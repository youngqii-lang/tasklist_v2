<?php

namespace App\Http\Requests\Calendar;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCalendarEventRequest extends FormRequest
{
    /**
     * Authorization is handled by CalendarEventPolicy on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The start is a date and a time; an end, when given, needs its time too. A shared agenda is seen by everyone,
     * an internal one only by its target divisions.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'required_with:end_date', 'date_format:H:i'],
            'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')],
            'is_shared' => ['required', 'boolean'],
            'target_division_ids' => ['exclude_if:is_shared,true', 'exclude_if:is_shared,1', 'required', 'array', 'min:1'],
            'target_division_ids.*' => ['integer', 'distinct', Rule::exists('divisions', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'integer' => ':attribute tidak valid.',
            'boolean' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'date_format' => ':attribute tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'end_time.required_with' => 'Jam selesai wajib diisi bersama tanggal selesai.',
            'target_division_ids.required' => 'Pilih minimal satu divisi tujuan untuk agenda internal.',
            'target_division_ids.min' => 'Pilih minimal satu divisi tujuan untuk agenda internal.',
            'target_division_ids.*.distinct' => 'Divisi tujuan yang sama dipilih lebih dari sekali.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul agenda',
            'description' => 'Deskripsi',
            'start_date' => 'Tanggal mulai',
            'start_time' => 'Jam mulai',
            'end_date' => 'Tanggal selesai',
            'end_time' => 'Jam selesai',
            'division_id' => 'Divisi penyelenggara',
            'is_shared' => 'Jenis agenda',
            'target_division_ids' => 'Divisi tujuan',
            'target_division_ids.*' => 'Divisi tujuan',
        ];
    }

    /**
     * The end must not come before the start, and a Supervisor only makes internal agendas of and for their own
     * division.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $errors = $validator->errors();

                if (! $errors->hasAny(['start_date', 'start_time', 'end_date', 'end_time']) && $this->filled(['end_date', 'end_time'])) {
                    $start = Carbon::createFromFormat('!Y-m-d H:i', "{$this->input('start_date')} {$this->input('start_time')}");
                    $end = Carbon::createFromFormat('!Y-m-d H:i', "{$this->input('end_date')} {$this->input('end_time')}");

                    if ($end->lt($start)) {
                        $errors->add('end_time', 'Waktu selesai tidak boleh sebelum waktu mulai.');
                    }
                }

                $user = $this->user();

                if ($user->isAdmin() || $user->isManager()) {
                    return;
                }

                if ($this->boolean('is_shared')) {
                    $errors->add('is_shared', 'Supervisor hanya dapat membuat agenda internal untuk divisinya.');
                }

                if (! $errors->has('division_id') && (int) $this->input('division_id') !== $user->division_id) {
                    $errors->add('division_id', 'Supervisor hanya dapat membuat agenda untuk divisinya sendiri.');
                }

                $otherTargets = collect($this->input('target_division_ids', []))->reject(fn (mixed $id) => (int) $id === $user->division_id);

                if (! $errors->has('target_division_ids') && $otherTargets->isNotEmpty()) {
                    $errors->add('target_division_ids', 'Supervisor hanya dapat menujukan agenda ke divisinya sendiri.');
                }
            },
        ];
    }
}
