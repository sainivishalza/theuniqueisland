<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * What a brand-new live site needs: roles, the admin account (random password printed once), countries and the starter guides.
 * Unlike DatabaseSeeder it adds NO demo data, so it is safe to run on production:  php artisan db:seed --class=ProductionSeeder --force
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesSeeder::class, AdminSeeder::class, CountrySeeder::class, GuideSeeder::class]);
    }
}
