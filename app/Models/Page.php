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

    protected $fillable = [
        'created_at',
        'slug', 'title', 'blocks', 'meta_title', 'meta_description', 'is_published',
        'kind',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['slug', 'is_published', 'kind'])->logOnlyDirty();
    }

    /**
     * The same guide written in the visitor's language: a page of kind "language" whose address is this one plus "--es", "--fr" and so on.
     * Falls back to this page when there is none.
     */
    public function inLocale(string $locale): self
    {
        return $locale === 'en' ? $this : (self::where('kind', 'language')->where('is_published', true)->where('slug', $this->slug.'--'.$locale)->first() ?? $this);
    }

    protected function casts(): array
    {
        return ['blocks' => 'array', 'is_published' => 'boolean'];
    }
}
