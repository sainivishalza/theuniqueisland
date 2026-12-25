<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** A group of islands offered together to investors, put together by the owner of the site. Each island keeps its own seller. */
class IslandPackage extends Model
{
    protected $fillable = ['slug', 'title', 'intro', 'island_ids', 'is_published'];

    protected function casts(): array
    {
        return ['island_ids' => 'array', 'is_published' => 'boolean'];
    }

    /** @return Collection<int, Island> the package's islands that are live now */
    public function islands(): Collection
    {
        return Island::live()->whereIn('id', (array) $this->island_ids)->forCards()->with(['country', 'media'])->get();
    }
}
