<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A browser that asked to be told about new islands. Only the browser's own push address and keys are kept, nothing about the person. */
class PushSubscription extends Model
{
    protected $fillable = ['endpoint', 'public_key', 'auth_token', 'locale', 'last_sent_at'];

    protected function casts(): array
    {
        return ['last_sent_at' => 'datetime'];
    }
}
