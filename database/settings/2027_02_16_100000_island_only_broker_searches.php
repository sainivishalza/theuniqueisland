<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private const FIRST_LIST = [
        'private island for sale broker', 'island real estate agency', 'islands for sale listings', 'private island sales specialist',
        'island for sale caribbean broker', 'island for sale philippines', 'island for sale fiji', 'island for sale canada', 'island for sale greece',
        'island for sale indonesia', 'island for sale belize', 'island for sale panama', 'island for sale scotland', 'island for sale sweden',
    ];

    public function up(): void
    {
        // Searches aimed at sites that sell islands, worldwide and in several languages, rather than general estate agents. A list the owner changed in Admin is kept.
        $this->migrator->update('outreach.broker_searches', fn ($searches) => $searches === self::FIRST_LIST ? [
            '"private islands for sale" broker', '"private island" broker', '"islands for sale" private island specialist', '"private island for sale" agency',
            '"private island for sale" caribbean', '"private island for sale" bahamas', '"private island for sale" belize', '"private island for sale" panama',
            '"private island for sale" philippines', '"private island for sale" fiji', '"private island for sale" indonesia', '"private island for sale" greece',
            '"private island for sale" croatia', '"private island for sale" scotland', '"private island for sale" sweden', '"private island for sale" finland',
            '"private island for sale" canada', '"private island for sale" maine', '"private island for sale" florida', '"private island for sale" honduras',
            '"private island for sale" nicaragua', '"private island for sale" brazil', '"private island for sale" new zealand', '"private island for sale" seychelles',
            '"island for sale" real estate', '"islands for sale" property', '"island for sale" listing', 'buy an island real estate agency',
            '"island for sale" thailand', '"island for sale" malaysia', '"island for sale" vietnam', '"island for sale" sri lanka', '"island for sale" maldives',
            '"island for sale" mexico', '"island for sale" costa rica', '"island for sale" chile', '"island for sale" argentina', '"island for sale" ireland',
            '"island for sale" norway', '"island for sale" estonia', '"island for sale" italy', '"island for sale" france', '"island for sale" turkey',
            '"island for sale" australia', '"island for sale" papua new guinea', '"island for sale" vanuatu', '"island for sale" tonga', '"island for sale" ontario',
            '"isla en venta"', '"île à vendre"', '"insel zu verkaufen"', '"isola in vendita"', '"ø til salg"', '"saari myynnissä"',
        ] : $searches);
    }
};
