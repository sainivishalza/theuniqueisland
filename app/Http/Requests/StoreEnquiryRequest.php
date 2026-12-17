<?php

namespace App\Http\Requests;

use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnquiryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:buy,rent,general,report'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'check_in' => ['nullable', 'date', 'after_or_equal:today', 'required_if:type,rent'],
            'check_out' => ['nullable', 'date', 'after:check_in', 'required_if:type,rent'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100'],
            'cf-turnstile-response' => [new Turnstile],
        ];
    }
}
