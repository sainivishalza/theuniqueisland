<?php

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'email' => $this->email, 'phone' => $this->phone, 'country' => $this->country,
            'currency' => $this->currency, 'locale' => $this->locale, 'roles' => $this->getRoleNames()->values(),
            'host' => $this->whenLoaded('host', fn () => $this->host ? ['id' => $this->host->id, 'status' => $this->host->status] : null),
        ];
    }
}
