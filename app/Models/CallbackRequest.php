<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallbackRequest extends Model
{
    public const TOPICS = ['buying' => 'Buying an island', 'renting' => 'Renting an island', 'listing' => 'Listing my island', 'consultation' => 'A 20-minute consultation', 'walkthrough' => 'A live video walkthrough', 'trip' => 'Planning an inspection visit', 'other' => 'Something else'];

    protected $fillable = [
        'name', 'email', 'phone', 'topic', 'preferred_time', 'message', 'slot',
        'status',
    ];
}
