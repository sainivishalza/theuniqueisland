<?php

namespace App\Http\Resources\V1;

use App\Models\SavedSearch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SavedSearch */
class SavedSearchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'filters' => $this->filters, 'email_alerts' => $this->email_alerts, 'created_at' => $this->created_at?->toIso8601String()];
    }
}
