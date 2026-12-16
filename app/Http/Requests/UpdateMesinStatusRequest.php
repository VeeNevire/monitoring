<?php

namespace App\Http\Requests;

use App\Enums\MachineStatus;
use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMesinStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Admin, Role::Supervisor);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(MachineStatus::class)],
        ];
    }
}
