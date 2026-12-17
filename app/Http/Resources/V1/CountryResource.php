<?php

namespace App\Http\Resources\V1;

use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Country */
class CountryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'flag' => $this->flag, 'currency' => $this->currency, 'islands_count' => $this->whenCounted('islands')];
    }
}
