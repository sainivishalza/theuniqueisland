<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enquiry extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['check_in' => 'date', 'check_out' => 'date'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
