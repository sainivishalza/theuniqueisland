<?php

namespace App\Http\Resources\V1;

use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enquiry */
class EnquiryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'type' => $this->type, 'status' => $this->status,
            'island' => $this->whenLoaded('island', fn () => ['slug' => $this->island->slug, 'title' => $this->island->getTranslation('title', 'en')]),
            'name' => $this->name, 'email' => $this->email, 'phone' => $this->phone, 'message' => $this->message,
            'check_in' => $this->check_in?->toDateString(), 'check_out' => $this->check_out?->toDateString(), 'guests' => $this->guests,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
