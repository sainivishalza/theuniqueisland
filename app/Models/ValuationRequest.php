<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An owner who asked "what is my island worth": their answers, the range shown to them from similar listings, and where it stands. */
class ValuationRequest extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'listed' => 'Listed with us', 'closed' => 'Closed'];

    protected $fillable = ['name', 'email', 'country_code', 'area_ha', 'island_type', 'details', 'estimate_low', 'estimate_high', 'status'];

    protected function casts(): array
    {
        return ['area_ha' => 'decimal:2', 'estimate_low' => 'decimal:2', 'estimate_high' => 'decimal:2'];
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }
}
