<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone who asked on the site for new islands on WhatsApp. Replying STOP ends it. */
class WhatsappSubscriber extends Model
{
    protected $fillable = ['phone', 'locale', 'confirmed_at', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }
}
