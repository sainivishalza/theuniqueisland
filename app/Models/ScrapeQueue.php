<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapeQueue extends Model
{
    protected $table = 'scrape_queue';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['facts' => 'array'];
    }
}
