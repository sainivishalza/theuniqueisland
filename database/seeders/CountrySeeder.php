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
        ['AU', 'Australia', '🇦🇺', 'AUD'], ['BR', 'Brazil', '🇧🇷', 'BRL'], ['CL', 'Chile', '🇨🇱', 'CLP'], ['ID', 'Indonesia', '🇮🇩', 'IDR'],
        ['IE', 'Ireland', '🇮🇪', 'EUR'], ['IT', 'Italy', '🇮🇹', 'EUR'], ['NI', 'Nicaragua', '🇳🇮', 'NIO'], ['NO', 'Norway', '🇳🇴', 'NOK'],
        ['FI', 'Finland', '🇫🇮', 'EUR'], ['PF', 'French Polynesia', '🇵🇫', 'XPF'], ['GD', 'Grenada', '🇬🇩', 'XCD'], ['SE', 'Sweden', '🇸🇪', 'SEK'],
        ['TH', 'Thailand', '🇹🇭', 'THB'], ['US', 'United States', '🇺🇸', 'USD'], ['VI', 'US Virgin Islands', '🇻🇮', 'USD'], ['VU', 'Vanuatu', '🇻🇺', 'VUV'],
        ['GB', 'Scotland and United Kingdom', '🇬🇧', 'GBP'],
    ];

    public function run(): void
    {
        foreach (self::COUNTRIES as [$code, $name, $flag, $currency]) {
            Country::updateOrCreate(['code' => $code], compact('name', 'flag', 'currency'));
        }
    }
}
