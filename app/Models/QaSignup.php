<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A sign-up for the monthly live questions and answers session, with an optional question to answer there. */
class QaSignup extends Model
{
    protected $fillable = ['name', 'email', 'question', 'session_on'];

    protected function casts(): array
    {
        return ['session_on' => 'date'];
    }
}
