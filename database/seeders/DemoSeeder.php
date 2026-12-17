<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Host;
use App\Models\Island;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Everything created here is flagged is_demo (or demo email) so `php artisan demo:purge` can remove it. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $hosts = collect(range(1, 3))->map(function (int $i) {
            $user = User::factory()->create(['email' => "demo-host{$i}@example.test"]);
            $user->assignRole('host');

            return Host::factory()->create(['user_id' => $user->id]);
        });

        User::factory(5)->sequence(fn ($s) => ['email' => "demo-user{$s->index}@example.test"])
            ->create()->each->assignRole('user');

        $codes = array_column(CountrySeeder::COUNTRIES, 0);

        foreach (range(0, 29) as $i) {
            Island::factory()->create([
                'host_id' => $hosts[$i % 3]->id,
                'country_code' => $codes[$i % count($codes)],
                'is_demo' => true,
            ]);
        }

        foreach ([
            ['Can foreigners own an island?', 'Rules differ by country. In the Philippines foreigners cannot own land but can lease long-term or buy through a corporation. Always take local legal advice.'],
            ['How do I verify title?', 'Ask for the title documents, check them with the local land registry, and use an independent lawyer before paying any deposit.'],
            ['Can I rent an island by the week?', 'Yes. Filter by Rent, choose your dates and guests, and send a request to the host.'],
        ] as $n => [$q, $a]) {
            Faq::create(['question' => ['en' => $q], 'answer' => ['en' => $a], 'sort' => $n, 'is_demo' => true]);
        }

        foreach ([['A. Marlowe', 'Buyer, UK'], ['S. Reyes', 'Host, Palawan'], ['K. Nakamura', 'Renter, Japan']] as [$author, $role]) {
            Testimonial::create(['author' => $author, 'role' => $role, 'quote' => 'Clear listings and honest ownership information. Demo testimonial.', 'is_demo' => true]);
        }
    }
}
