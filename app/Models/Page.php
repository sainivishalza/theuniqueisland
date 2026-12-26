<?php

namespace App\Models;

use App\Jobs\PingIndexNow;
use App\Settings\IntegrationSettings;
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

    protected static function booted(): void
    {
        // Search engines hear about a guide, news item or page when it is published or changed.
        static::saved(function (Page $page) {
            if (! $page->is_published || ! in_array($page->kind, ['guide', 'news', 'page'], true)
                || ! ($page->wasRecentlyCreated || $page->wasChanged(['is_published', 'title', 'blocks', 'slug']))
                || ! rescue(fn () => app(IntegrationSettings::class)->indexnow, false, false)) {
                return;
            }
            $address = match (true) {
                $page->kind === 'guide' => route('guides.show', $page->slug),
                $page->kind === 'news' => route('news.show', $page->slug),
                $page->slug === 'home' => url('/'),
                default => route('page', $page->slug),
            };
            dispatch(PingIndexNow::page($address))->afterCommit();
        });
    }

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
