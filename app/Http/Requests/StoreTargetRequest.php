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
            'target_date' => ['required', 'date_format:Y-m-d'],
            'target_open_batches' => ['nullable', 'integer', 'min:1', 'max:100'],
            'jigs_per_batch' => ['nullable', 'integer', 'min:1', 'max:6'],
            'stay_per_jig' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'target_quantity' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $batches = (int) ($this->input('target_open_batches') ?: 6);
        $jigs = (int) ($this->input('jigs_per_batch') ?: 6);
        $stayPerJig = (int) ($this->input('stay_per_jig') ?: 250);
        $quantity = $this->filled('target_quantity')
            ? $this->integer('target_quantity')
            : $batches * $jigs * $stayPerJig;

        return [
            'mesin_id' => $this->integer('mesin_id'),
            'product_id' => $this->integer('product_id'),
            'target_date' => $this->input('target_date'),
            'target_open_batches' => $batches,
            'jigs_per_batch' => $jigs,
            'stay_per_jig' => $stayPerJig,
            'target_quantity' => $quantity,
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
                    ->whereDate('target_date', $this->input('target_date'))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('target_date', 'Target untuk kombinasi mesin, produk, dan tanggal ini sudah ada.');
                }
            },
        ];
    }
}
