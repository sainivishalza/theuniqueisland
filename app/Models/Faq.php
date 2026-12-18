<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class Faq extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['question', 'answer'];

    protected $fillable = [
        'question', 'answer', 'sort', 'is_demo', 'answered_by', 'answered_by_role',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['sort'])->logOnlyDirty();
    }
}
