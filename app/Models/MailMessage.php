<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One email between the site and a broker or anyone who wrote to the site's address. Text only: nothing from outside is ever rendered as a page. */
class MailMessage extends Model
{
    protected $fillable = ['host_id', 'direction', 'email', 'name', 'subject', 'body', 'message_id', 'read_at', 'sent_at', 'attachments', 'is_spam'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'sent_at' => 'datetime', 'attachments' => 'array', 'is_spam' => 'boolean'];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }
}
