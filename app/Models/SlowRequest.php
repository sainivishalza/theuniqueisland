<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A page or database query that took longer than the limit in System, Panels. */
class SlowRequest extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['path', 'kind', 'ms', 'detail'];
}
