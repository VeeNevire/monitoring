<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\TargetProduksi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTargetRequest extends FormRequest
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
            'mesin_id' => ['required', 'integer', 'exists:mesin,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'target_date' => ['required', 'date_format:Y-m-d'],
            'target_quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exists = TargetProduksi::query()
                    ->where('mesin_id', $this->integer('mesin_id'))
                    ->where('product_id', $this->integer('product_id'))
                    ->where('shift_id', $this->integer('shift_id'))
                    ->whereDate('target_date', $this->input('target_date'))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('target_date', 'Target untuk kombinasi mesin, produk, shift, dan tanggal ini sudah ada.');
                }
            },
        ];
    }
}
