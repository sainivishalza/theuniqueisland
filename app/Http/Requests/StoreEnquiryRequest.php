<?php

namespace App\Http\Requests;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Rules\Turnstile;
use App\Support\Currency;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnquiryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:buy,rent,general,report,offer'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'follow_up_consent' => ['sometimes', 'boolean'],
            'offer_amount' => ['nullable', 'required_if:type,offer', 'numeric', 'min:1', 'max:1000000000000'],
            'offer_currency' => ['nullable', 'required_with:offer_amount', 'string', 'size:3', 'in:'.implode(',', Currency::SUPPORTED)],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'check_in' => ['nullable', 'date', 'after_or_equal:today', 'required_if:type,rent'],
            'check_out' => ['nullable', 'date', 'after:check_in', 'required_if:type,rent'],
            'needs' => ['sometimes', 'array', 'max:8'],
            'needs.*' => ['string', 'max:20'],
            'claim' => ['sometimes', 'boolean'],
            'also' => ['sometimes', 'array', 'max:3'],
            'also.*' => ['string', 'max:255'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100'],
            'budget_band' => ['nullable', 'in:'.implode(',', array_keys(Enquiry::BUDGETS))],
            'voice_note' => ['nullable', 'file', 'max:5120', 'mimetypes:audio/webm,audio/ogg,audio/mpeg,audio/mp4,audio/x-m4a,audio/wav,audio/x-wav,video/webm'],
            'buyer_timeline' => ['nullable', 'in:'.implode(',', array_keys(Deal::TIMELINES))],
            'funding' => ['nullable', 'in:'.implode(',', array_keys(Enquiry::FUNDING))],
            'cf-turnstile-response' => [new Turnstile],
        ];
    }
}
