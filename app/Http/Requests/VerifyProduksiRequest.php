<?php

namespace App\Http\Requests;

use App\Enums\ProduksiStatus;
use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyProduksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Supervisor, Role::Admin);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ProduksiStatus::Verified->value, ProduksiStatus::Rejected->value])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
