<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreDowntimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Operator, Role::Supervisor, Role::Admin);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mesin_id' => ['required', 'integer', 'exists:mesin,id'],
            'reason_id' => ['required', 'integer', 'exists:downtime_reasons,id'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'mulai' => ['nullable', 'date_format:H:i'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason_id.required' => 'Pilih kategori penyebab downtime.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mulai' => 'waktu mulai berhenti',
            'action_taken' => 'catatan',
        ];
    }

    /**
     * Waktu mulai hari ini pada jam yang diisi. Jam yang belum terjadi hari ini dianggap kemarin (shift malam).
     */
    public function startTime(): Carbon
    {
        if (! $this->filled('mulai')) {
            return now()->startOfMinute();
        }

        $start = Carbon::createFromFormat('Y-m-d H:i', today()->toDateString().' '.$this->input('mulai'))->startOfMinute();

        return $start->greaterThan(now()) ? $start->subDay() : $start;
    }
}
