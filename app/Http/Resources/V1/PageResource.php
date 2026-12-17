<?php

namespace App\Http\Resources\V1;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Page */
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['slug' => $this->slug, 'kind' => $this->kind, 'title' => $this->getTranslation('title', 'en'), 'blocks' => $this->blocks ?? [], 'meta_title' => $this->meta_title, 'meta_description' => $this->meta_description, 'is_published' => $this->when($request->user()?->hasAnyRole(['super_admin', 'admin']), $this->is_published), 'updated_at' => $this->updated_at?->toIso8601String()];
    }
}
