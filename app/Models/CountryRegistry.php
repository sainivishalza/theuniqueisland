<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A country's land registry. The site looks a title up itself only where the owner marked automated look-ups as allowed. */
class CountryRegistry extends Model
{
    public const ACCESS = ['open_api' => 'Official open API', 'open_search' => 'Official open search page', 'login' => 'Needs a sign-in (you check it yourself)'];

    protected $fillable = ['country_code', 'name', 'url', 'access', 'lookup_url', 'automation_allowed', 'checklist'];

    protected function casts(): array
    {
        return ['automation_allowed' => 'boolean'];
    }

    public function canLookUp(): bool
    {
        return $this->automation_allowed && $this->access !== 'login' && filled($this->lookup_url) && str_contains((string) $this->lookup_url, '{title}');
    }
}
