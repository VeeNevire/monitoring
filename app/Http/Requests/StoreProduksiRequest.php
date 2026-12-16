<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProduksiRequest extends FormRequest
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
            'mesin_id' => ['required', 'integer', 'exists:mesin,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'production_date' => ['required', 'date_format:Y-m-d'],
            'good_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'reject_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'total_quantity' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('total_quantity')) {
                    return;
                }

                if ((int) $this->input('good_quantity') + (int) $this->input('reject_quantity') !== (int) $this->input('total_quantity')) {
                    $validator->errors()->add('total_quantity', 'Jumlah total harus sama dengan jumlah bagus ditambah reject.');
                }
            },
        ];
    }
}
