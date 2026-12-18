<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapeQueue extends Model
{
    protected $table = 'scrape_queue';

    protected $fillable = [
        'source', 'source_url', 'facts', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['facts' => 'array'];
    }
}
