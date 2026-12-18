<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryReply extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'created_at',
        'enquiry_id', 'user_id', 'body', 'shared_email',
    ];

    protected function casts(): array
    {
        return ['shared_email' => 'boolean', 'created_at' => 'datetime'];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
