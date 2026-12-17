<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['title'];

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['slug', 'is_published', 'kind'])->logOnlyDirty();
    }

    protected function casts(): array
    {
        return ['blocks' => 'array', 'is_published' => 'boolean'];
    }
}
