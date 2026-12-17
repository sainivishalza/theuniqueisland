<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasTranslations;

    public array $translatable = ['title'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'is_published' => 'boolean'];
    }
}
