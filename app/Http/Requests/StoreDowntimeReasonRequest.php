<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\DowntimeReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDowntimeReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(Role::Admin);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('downtime_reasons', 'code')],
            'category' => ['required', 'string', Rule::in(DowntimeReason::CATEGORIES)],
            'description' => ['required', 'string', 'max:255'],
        ];
    }
}
