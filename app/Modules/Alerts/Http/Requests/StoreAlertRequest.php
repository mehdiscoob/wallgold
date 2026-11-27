<?php

namespace App\Modules\Alerts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'target_price' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
