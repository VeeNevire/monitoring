<?php

namespace App\Http\Requests;

use App\Enums\MachineProcessType;
use App\Enums\MachineStatus;
use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMesinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Admin, Role::Supervisor);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->code) ? trim($this->code) : $this->code,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:50', Rule::unique('mesin', 'code')->ignore($this->route('mesin'))],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'process_type' => ['nullable', Rule::enum(MachineProcessType::class)],
            'capacity_per_hour' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'status' => ['required', Rule::enum(MachineStatus::class)],
        ];
    }
}
