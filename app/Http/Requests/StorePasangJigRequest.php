<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePasangJigRequest extends FormRequest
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
            'stok_masuk_id' => ['required', 'integer', 'exists:stok_masuk,id'],
            'mesin_id' => ['required', 'integer', 'exists:mesin,id'],
            'stay_quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'jig_code' => ['nullable', 'string', 'max:50', Rule::unique('proses_jigs', 'jig_code')],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
