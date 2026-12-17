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
            $island = Island::factory()->create([
                'host_id' => $hosts[$i % 3]->id,
                'country_code' => $codes[$i % count($codes)],
                'is_demo' => true,
            ]);

            // Image generation and WebP conversions are slow, so skip them under the test runner.
            if (! app()->runningUnitTests()) {
                $this->attachPlaceholderPhoto($island, $i);
            }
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

    /** Generates a flat gradient image (no third-party photos) so demo cards and galleries render. */
    private function attachPlaceholderPhoto(Island $island, int $seed): void
    {
        $w = 1600;
        $h = 1000;
        $img = imagecreatetruecolor($w, $h);
        [$r1, $g1, $b1] = $this->hsl(($seed * 47) % 360, 0.55, 0.28);
        [$r2, $g2, $b2] = $this->hsl(($seed * 47 + 40) % 360, 0.60, 0.50);

        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $c = imagecolorallocate($img, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
            imageline($img, 0, $y, $w, $y, $c);
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR."demo-island-{$seed}.jpg";
        imagejpeg($img, $path, 80);
        imagedestroy($img);

        $island->addMedia($path)->withCustomProperties(['alt' => $island->getTranslation('title', 'en').' (demo image)'])->toMediaCollection('photos');
    }

    /** @return array{0:int,1:int,2:int} */
    private function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (intdiv($h, 60) % 6) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x], 3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        return [(int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255)];
    }
}
