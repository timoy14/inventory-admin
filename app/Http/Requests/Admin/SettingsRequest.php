<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Currency codes must already be uppercase (strict regex); input is not silently uppercased.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'currency_code' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'test_mode_message' => ['required', 'string', 'max:500'],
        ];
    }
}
