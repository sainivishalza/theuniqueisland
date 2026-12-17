<?php

namespace App\Http\Resources\V1;

use App\Models\Host;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Host */
class HostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'display_name' => $this->display_name, 'company' => $this->company, 'bio' => $this->bio, 'verified' => $this->verified_at !== null, 'islands_count' => $this->whenCounted('islands')];
    }
}
