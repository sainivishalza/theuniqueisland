<?php

use App\Models\CallbackRequest;
use App\Models\Island;
use App\Models\Menu;
use App\Models\User;
use App\Support\GuestPageCache;
use App\Support\PageCache;
use App\Support\Tour;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

/** Every text the views pass through __('...'), found by reading the templates. */
function viewStrings(): array
{
    $strings = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'[\\),]/", file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $s) {
                $strings[] = str_replace("\\'", "'", $s);
            }
        }
    }

    // The default menu labels are plain words in the layout, translated when shown.
    preg_match_all("/'label' => '((?:[^'\\\\]|\\\\.)*)'/", file_get_contents(resource_path('views/layouts/app.blade.php')), $labels);

    // Tour view names and explanations are defined in PHP and translated when shown.
    $tour = collect(Tour::labels())->flatten()->merge(collect(Tour::labels(true))->flatten())->merge(array_values(CallbackRequest::TOPICS))->merge(['Islands', 'Countries', 'Hectares', 'Verified listing', 'Partly checked', 'Not yet verified', 'Explore', 'Buy with care', 'Company', 'For hosts', 'List up to 3 islands for free.', 'My account', 'Overview', 'Favourites', 'Documents', 'Saved searches', 'My enquiries', 'Profile', 'Security', 'Hosting', 'Dashboard', 'Enquiries', 'Questions', 'Plan', 'Import', 'Details', 'Basics', 'Media', 'Pricing', 'Review', 'Never pay a deposit before verifying title.', 'We use cookies to improve your experience. You can accept or decline non-essential cookies.', 'Resume', 'Listing', 'Sale price', 'Per night', 'Area (ha)', 'Type', 'What to watch', 'Verification', 'Virtual views', 'Bedrooms', 'Max guests', 'Search', 'Verify', 'Connect', 'Filter by country, price, size and ownership type.', 'Review the ownership badge, documents and host verification.', 'Send an enquiry or booking request. No payments are taken on this site.', 'Freehold', 'Torrens title', 'Tax declaration only', 'Tax declaration', 'Leasehold', 'Corporation', 'Other', 'Ocean', 'Lake', 'River', 'Atoll', 'Coastal', 'Power', 'Solar', 'Fresh water', 'Wi-Fi', 'Dock', 'Airstrip', 'Villa', 'Staff quarters', 'Boat', 'You can own the land outright. Check the title with an independent local lawyer.', 'A government-guaranteed title. Foreign ownership may still be restricted: verify before paying anything.', 'A tax declaration is not proof of ownership. Treat with caution and seek legal advice.', 'You lease rather than own. Check the lease length and renewal terms.', 'Held through a company. Foreigners often buy via a locally registered corporation; get legal advice.', 'Ownership structure varies. Ask the host for documents and verify them independently.', 'below', 'above', 'within', 'Terms', 'Privacy', 'Contact', 'FAQ', 'News', 'Directory', 'How we verify', 'Scam alerts', 'Cost calculator', 'Asking prices', 'Buyer checklist', 'Find my island', 'Island wanted', 'Can foreigners buy an island?', 'This file cannot be marked with your name, so it is not sent. Ask the host to upload it as a JPG or PNG picture.'])->all();

    // Private broker and buyer pages: stage names, checklist, messages and emails written in PHP.
    $private = ['Your private page, where you can say yes or no thanks:', 'If you choose no thanks, we will not write to you again.', 'Thank you. We will check it before it appears on the site.', 'Island of the week', 'Thank you. We will check the new price before it changes on the site.', 'Lead', 'Viewing', 'Offer', 'Contract', 'Closed', 'Lost', 'Passport or ID ready', 'Proof of funds ready', 'Independent local lawyer appointed', 'Checked whether a foreign buyer permit is needed', 'Island visited or live walkthrough done', 'Title and boundaries checked by your lawyer', 'Thank you. Your listings stay on the site.', 'Done. Your listings have been removed from the public site.', 'Thank you. We have your answer.', 'Thank you. The agreement is accepted.', 'Thank you. We received your files.', 'Saved.', 'Your listings in the last 30 days', 'In the last 30 days your listings on The Unique Island had :views views and :enquiries enquiries.', 'Your page:', 'Your commission agreement with The Unique Island', 'Thank you. A copy of the agreement you accepted is attached.', 'Thank you. Our team will look at this message.', 'You will no longer see this person\'s messages in this deal.', 'Deal chats', 'Partner firm', 'My deals', 'Buyer', 'Broker or owner', 'The Unique Island team', 'Ask us', 'Thank you. Once our team has answered and checked it, your question appears on this page.', 'Thank you. Our team will answer here soon, and we will email you when they do.', 'Thank you. Our team will see this with your earlier messages.', 'The assistant is busy. Please try again in a minute.', 'Property transfer', 'Immigration and visas', 'Company formation', 'Thank you. This helps the partner firm prepare.', 'We asked :firm to join this chat. Our team has been told too.', 'Thank you. Our team will agree a date with the broker and confirm it here.', 'Thank you. We will check your island and let you know when it is live.', 'Your post is closed and no longer on the board.', 'Thank you. We will look at your website and email you.', 'Saved. Buyers see the new details once your firm is in the directory.', ':count reply|:count replies', ':count buyer on the island wanted board is looking in your countries.|:count buyers on the island wanted board are looking in your countries.', 'Done. You are now on the :plan plan, free of charge.', 'Request sent. We will email you an invoice, and activate the plan when it is paid.', 'Request sent. We will switch on the featured spot for you, free of charge.', 'Thank you. We will call you at the time you picked to confirm. Nothing is booked or paid yet.', 'That time was just taken. Please pick another.', 'Under USD 250,000', 'USD 250,000 to 1 million', 'USD 1 to 5 million', 'Over USD 5 million', 'Cash, funds ready', 'With a loan or financing', 'Not decided yet', 'Financing and loans', 'Thank you. The listing is off the site while we check.', ':type islands in :country', ':type islands listed in :country, with asking prices and ownership notes.', 'Sent. Check your inbox in a few minutes.'];

    return array_values(array_unique([...$strings, ...$labels[1], ...$tour, ...$private]));
}

function languageFile(string $code): array
{
    return json_decode(file_get_contents(lang_path("{$code}.json")), true, 512, JSON_THROW_ON_ERROR);
}

// ---------- the files ----------

it('translates every text the templates mark for translation, into every offered language', function () {
    $strings = viewStrings();
    expect(count($strings))->toBeGreaterThan(150);

    foreach (array_diff(config('app.supported_locales'), ['en']) as $code) {
        $file = languageFile($code);
        $missing = array_values(array_diff($strings, array_keys($file)));
        expect($missing)->toBe([], "{$code} is missing: ".implode(' | ', array_slice($missing, 0, 5)));
        expect(array_filter($file, fn ($v) => ! is_string($v) || trim($v) === ''))->toBe([], "{$code} has an empty translation");
    }
});

it('keeps the language files in step: the same keys everywhere, no leftover keys, and every offered language has a name', function () {
    $reference = array_keys(languageFile('es'));
    foreach (['fr', 'fil', 'zh', 'ar'] as $code) {
        expect(array_keys(languageFile($code)))->toEqualCanonicalizing($reference, $code);
    }
    expect(array_values(array_diff($reference, viewStrings())))->toBe([], 'a translation is no longer used by any template');

    foreach (config('app.supported_locales') as $code) {
        expect(config('app.locale_names'))->toHaveKey($code);
    }
});

it('does not let a translation change a placeholder or link target', function () {
    foreach (['es', 'fr', 'fil', 'zh', 'ar'] as $code) {
        foreach (languageFile($code) as $english => $translated) {
            expect(preg_match_all('/:\w+|https?:\/\/\S+|<[^>]+>/', $translated))->toBe(preg_match_all('/:\w+|https?:\/\/\S+|<[^>]+>/', $english), "{$code}: {$english}");
        }
    }
});

// ---------- choosing a language ----------

it('lists the languages in the switcher by their own names and switches the page', function () {
    $this->get('/')->assertSee('Español')->assertSee('Français')->assertSee('Filipino')->assertSee('中文')->assertSee('العربية')->assertSee('Find an island of your own.')->assertSee('lang="en"', false)->assertSee('dir="ltr"', false);

    $this->get('/locale/es')->assertRedirect();
    $this->get('/')->assertSee('Encuentra una isla para ti.')->assertDontSee('Find an island of your own.')->assertSee('lang="es"', false);

    $this->get('/locale/fil')->assertRedirect();
    $this->get('/')->assertSee('Hanapin ang sarili mong isla.');
    $this->get('/locale/zh');
    $this->get('/')->assertSee('找到属于你的岛屿。');
    $this->get('/locale/en');
    $this->get('/')->assertSee('Find an island of your own.');

    $this->get('/locale/xx')->assertNotFound();
});

it('writes Arabic right to left and every other offered language left to right', function () {
    $this->get('/locale/ar');
    $this->get('/')->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false)->assertSee('اعثر على جزيرتك الخاصة.');

    foreach (['es', 'fr', 'fil', 'zh'] as $code) {
        $this->get("/locale/{$code}");
        $this->get('/')->assertSee('dir="ltr"', false);
    }
});

it('follows the browser language the first time, lets a visitor override it, and falls back to English', function () {
    $this->withHeaders(['Accept-Language' => 'es-MX,es;q=0.9,en;q=0.5'])->get('/')->assertSee('Encuentra una isla para ti.');
    $this->withHeaders(['Accept-Language' => 'fr-CA,fr;q=0.9'])->get('/')->assertSee('Trouvez votre propre île.');
    $this->withHeaders(['Accept-Language' => 'tl-PH,tl;q=0.9'])->get('/')->assertSee('Hanapin ang sarili mong isla.');
    $this->withHeaders(['Accept-Language' => 'zh-CN,zh;q=0.9'])->get('/')->assertSee('找到属于你的岛屿。');
    $this->withHeaders(['Accept-Language' => 'ja,ko;q=0.8'])->get('/')->assertSee('Find an island of your own.'); // none offered

    $this->get('/locale/fr');
    $this->withHeaders(['Accept-Language' => 'es'])->get('/')->assertSee('Trouvez votre propre île.'); // their own choice beats the browser
});

it('keeps cached pages apart by language, and shows untranslated text in English', function () {
    $keyFor = function (string $locale) {
        app()->setLocale($locale);

        return (new GuestPageCache)->useCacheNameSuffix(Request::create('/'));
    };
    expect($keyFor('es'))->not->toBe($keyFor('fr'))->and($keyFor('en'))->not->toBe($keyFor('es'));

    app()->setLocale('es');
    expect(__('A sentence nobody translated yet.'))->toBe('A sentence nobody translated yet.');
});

it('only declares the default language to search engines, because languages are chosen per visitor', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('hreflang="en"')->toContain('hreflang="x-default"')->toContain('?lang=es')->toContain('?lang=ar');
});

// ---------- translated pages ----------

it('translates the island page and the search filters', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 500000, 'sale_currency' => 'USD', 'title' => ['en' => 'Language Cay']]);

    $this->get('/locale/fr');
    $this->get('/island/'.$island->slug)->assertSee('Faire une offre')->assertSee('Questions et réponses')->assertSee('Language Cay'); // the listing's own title stays as the host wrote it
    $this->get('/islands')->assertSee('Appliquer les filtres')->assertSee('Distance d’un aéroport', false);

    $this->get('/locale/es');
    $this->get('/login')->assertSee('Iniciar sesión')->assertSee('¿Olvidaste tu contraseña?');
});

it('translates the default menu labels but leaves labels an admin typed alone', function () {
    $this->get('/locale/es');
    $this->get('/')->assertSee('Comprar')->assertSee('Alquilar')->assertSee('Guías');

    Menu::create(['location' => 'header', 'items' => [['label' => 'Our Story', 'url' => '/about']]]);
    PageCache::flush();
    $this->get('/')->assertSee('Our Story');
})->skip(fn () => ! class_exists(Menu::class), 'no menu model');

it('remembers a signed-in visitors language choice from their profile', function () {
    $user = User::factory()->create(['locale' => 'es', 'currency' => 'USD']);

    $this->actingAs($user)->put(route('account.profile.update'), ['name' => $user->name, 'country' => 'PH', 'currency' => 'USD', 'locale' => 'fr']);
    $this->actingAs($user)->get('/')->assertSee('Trouvez votre propre île.');
    $this->actingAs($user)->put(route('account.profile.update'), ['name' => $user->name, 'country' => 'PH', 'currency' => 'USD', 'locale' => 'xx'])->assertSessionHasErrors('locale');
});
