<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnableCompanyCurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'currency_id' => ['required_without:code', 'nullable', 'integer', Rule::exists('currencies', 'id')->where('is_active', true)],
            'code' => ['required_without:currency_id', 'nullable', 'string', 'max:10'],
            'name' => ['required_with:code', 'nullable', 'string', 'max:80'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
