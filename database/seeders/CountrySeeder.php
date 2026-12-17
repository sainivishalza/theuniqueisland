<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public const COUNTRIES = [
        ['PH', 'Philippines', '🇵🇭', 'PHP'], ['FJ', 'Fiji', '🇫🇯', 'FJD'], ['BS', 'Bahamas', '🇧🇸', 'BSD'],
        ['BZ', 'Belize', '🇧🇿', 'BZD'], ['MV', 'Maldives', '🇲🇻', 'MVR'], ['GR', 'Greece', '🇬🇷', 'EUR'],
        ['HR', 'Croatia', '🇭🇷', 'EUR'], ['PA', 'Panama', '🇵🇦', 'USD'], ['CA', 'Canada', '🇨🇦', 'CAD'],
        ['HN', 'Honduras', '🇭🇳', 'HNL'],
    ];

    public function run(): void
    {
        foreach (self::COUNTRIES as [$code, $name, $flag, $currency]) {
            Country::updateOrCreate(['code' => $code], compact('name', 'flag', 'currency'));
        }
    }
}
