<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResolveDowntimeRequest extends FormRequest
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
            'action_taken' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
