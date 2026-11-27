<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['deposit', 'data', 'airtime', 'electricity', 'water'])],
            'description' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'The selected transaction type is invalid.',
            'amount.gt' => 'The amount must be greater than zero.',
            'amount.decimal' => 'The amount may not have more than two decimal places.',
            'amount.max' => 'The amount may not exceed 99,999,999.99.',
        ];
    }
}
