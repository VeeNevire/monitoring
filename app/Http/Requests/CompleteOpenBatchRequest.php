<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\ProsesOpen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteOpenBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Operator, Role::Admin, Role::Supervisor);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'temperature_celsius' => ['nullable', 'integer', 'min:'.ProsesOpen::TARGET_TEMPERATURE, 'max:500'],
            'good_quantity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'reject_quantity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
