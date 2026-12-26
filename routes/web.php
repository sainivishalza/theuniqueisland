<?php

use App\Actions\Account\Impersonate;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Admin\MetaConnectController;
use App\Http\Controllers\Host\AvailabilityController;
use App\Http\Controllers\Host\BecomeHostController;
use App\Http\Controllers\Host\DashboardController;
use App\Http\Controllers\Host\EnquiryInboxController;
use App\Http\Controllers\Host\ImportController;
use App\Http\Controllers\Host\IslandWizardController;
use App\Http\Controllers\Host\PhotoController;
use App\Http\Controllers\Host\PlanController;
use App\Http\Controllers\Host\RenewLinkController;
use App\Http\Controllers\Host\TourController;
use App\Http\Controllers\Web\AccountChatController;
use App\Http\Controllers\Web\AgentChatController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BrokerController;
use App\Http\Controllers\Web\BrokerReviewController;
use App\Http\Controllers\Web\BuyerController;
use App\Http\Controllers\Web\BuyerMessagesController;
use App\Http\Controllers\Web\BuyingGuideController;
use App\Http\Controllers\Web\CallbackController;
use App\Http\Controllers\Web\CompareController;
use App\Http\Controllers\Web\CountryController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\DealOutcomeController;
use App\Http\Controllers\Web\DealRoomController;
use App\Http\Controllers\Web\DiscoverController;
use App\Http\Controllers\Web\DocumentRoomController;
use App\Http\Controllers\Web\EnquiryController;
use App\Http\Controllers\Web\FavouriteController;
use App\Http\Controllers\Web\GrowthController;
use App\Http\Controllers\Web\GuideController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\HostController;
use App\Http\Controllers\Web\IdCheckWebhookController;
use App\Http\Controllers\Web\InfoController;
use App\Http\Controllers\Web\IslandController;
use App\Http\Controllers\Web\MatchController;
use App\Http\Controllers\Web\MetaWebhookController;
use App\Http\Controllers\Web\NearbyController;
use App\Http\Controllers\Web\NewsController;
use App\Http\Controllers\Web\NewsletterController;
use App\Http\Controllers\Web\OutreachOptOutController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PartnerController;
use App\Http\Controllers\Web\PartnerSiteController;
use App\Http\Controllers\Web\PassportController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PinController;
use App\Http\Controllers\Web\PlansController;
use App\Http\Controllers\Web\PublicQuestionsController;
use App\Http\Controllers\Web\QuestionController;
use App\Http\Controllers\Web\QuickListingController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SavedIslandsController;
use App\Http\Controllers\Web\SavedSearchController;
use App\Http\Controllers\Web\ScamAlertController;
use App\Http\Controllers\Web\SeoPagesController;
use App\Http\Controllers\Web\SocialAuthController;
use App\Http\Controllers\Web\StoryController;
use App\Http\Controllers\Web\TwoFactorController;
use App\Http\Controllers\Web\ViewingBookingController;
use App\Http\Controllers\Web\WantedController;
use App\Http\Controllers\Web\WhatsAppWebhookController;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\Page;
use App\Settings\PanelSettings;
use App\Support\Area;
use App\Support\HealthCheck;
use App\Support\IslandVocab;
use App\Support\SmartSearch;
use App\Support\ViewCounter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Honeypot\ProtectAgainstSpam;
use Spatie\ResponseCache\Middlewares\CacheResponse;

// Public, read-only pages are cached for guests (see App\Support\GuestPageCache).
// How many islands the home search would show, asked as the visitor fills it in.
Route::get('/search/count', [IslandController::class, 'count'])->middleware('throttle:60,1')->name('islands.count');
// "Describe the island you want": a sentence turned into the search filters.
Route::get('/search/ask', function (Request $request) {
    $text = is_string($request->query('ask')) ? mb_substr(trim($request->query('ask')), 0, 200) : '';
    $filters = $text === '' ? [] : SmartSearch::parse($text);
    $listing = $filters['listing'] ?? null;
    unset($filters['listing']);

    return redirect()->to(($listing === 'rent' ? route('islands.rent') : ($listing === 'sale' ? route('islands.buy') : route('islands.index'))).($filters ? '?'.http_build_query($filters) : ''));
})->middleware('throttle:30,1')->name('islands.ask');

Route::middleware(CacheResponse::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/islands', [IslandController::class, 'index'])->name('islands.index');
    Route::get('/buy', [IslandController::class, 'index'])->defaults('listing', 'sale')->name('islands.buy');
    Route::get('/rent', [IslandController::class, 'index'])->defaults('listing', 'rent')->name('islands.rent');
    Route::post('/island/{slug}/questions', [QuestionController::class, 'store'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('islands.questions.store');
    Route::post('/compare/share', [CompareController::class, 'share'])->middleware('throttle:10,1')->name('shortlist.store');
    Route::get('/shortlist/{code}', [CompareController::class, 'show'])->where('code', '[a-z0-9]{10}')->name('shortlist.show');
    Route::get('/embed/island/{slug}', [IslandController::class, 'embed'])->name('islands.embed');
    Route::get('/island/{slug}/availability.ics', [IslandController::class, 'calendar'])->name('islands.calendar');
    Route::get('/island/{slug}/story', [StoryController::class, 'show'])->name('islands.story');
    Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');
    Route::get('/countries/{code}', [CountryController::class, 'show'])->where('code', '[A-Za-z]{2}')->name('countries.show');
    Route::get('/countries/{code}/regions/{region}', [CountryController::class, 'region'])->where(['code' => '[A-Za-z]{2}', 'region' => '[a-z0-9-]{1,80}'])->name('countries.region');
    Route::get('/islands/type/{type}', [IslandController::class, 'byType'])->whereIn('type', array_keys(IslandVocab::ISLAND_TYPES))->name('islands.type');
    Route::get('/countries/{code}/type/{type}', [IslandController::class, 'countryType'])->where('code', '[A-Za-z]{2}')->whereIn('type', array_keys(IslandVocab::ISLAND_TYPES))->name('islands.country-type');
    Route::get('/saved', [SavedIslandsController::class, 'show'])->name('islands.saved');
    Route::get('/refer', function () {
        abort_unless(app(PanelSettings::class)->referral_page, 404);

        return view('pages.refer');
    })->name('refer');
    Route::get('/island-prices', [SeoPagesController::class, 'prices'])->name('island-prices');
    Route::get('/countries/{code}/under/{amount}', [IslandController::class, 'countryUnder'])->where('code', '[A-Za-z]{2}')->whereIn('amount', IslandController::BUDGETS)->name('islands.country-under');
    Route::get('/buy/under/{amount}', [IslandController::class, 'underBudget'])->whereIn('amount', IslandController::BUDGETS)->name('islands.under');
    Route::get('/island/{slug}/passport', [PassportController::class, 'show'])->name('islands.passport');
    Route::get('/island/{slug}', [IslandController::class, 'show'])->name('islands.show');
    Route::get('/buying-guide/{code}', [BuyingGuideController::class, 'show'])->where('code', '[A-Za-z]{2}')->name('buying-guides.show');
    Route::get('/hosts', [HostController::class, 'index'])->name('hosts.index');
    Route::get('/hosts/{host}', [HostController::class, 'show'])->name('hosts.show');
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
    Route::get('/buying-rules/compare', [SeoPagesController::class, 'compareRules'])->name('rules.compare');
    Route::get('/new-and-sold/{month?}', [SeoPagesController::class, 'newAndSold'])->where('month', '20\d\d-(0[1-9]|1[0-2])')->name('new-and-sold');
    Route::get('/guides/{slug}', [GuideController::class, 'show'])->name('guides.show');
    Route::get('/faq', [PageController::class, 'faq'])->name('faq');
    Route::get('/cost-calculator', [PageController::class, 'costCalculator'])->name('cost-calculator');
    Route::get('/wanted', [WantedController::class, 'index'])->name('wanted');
    Route::post('/wanted', [WantedController::class, 'store'])->middleware(['throttle:3,10', ProtectAgainstSpam::class])->name('wanted.store');
    Route::post('/wanted/{post}/reply', [WantedController::class, 'reply'])->whereNumber('post')->middleware(['auth', 'verified', 'throttle:10,60'])->name('wanted.reply');
    Route::get('/questions', [PublicQuestionsController::class, 'index'])->name('questions.index');
    Route::get('/investors', [GrowthController::class, 'investors'])->name('investors');
    Route::get('/press', [GrowthController::class, 'press'])->name('press');
    Route::get('/trip-planner', [GrowthController::class, 'tripPlanner'])->name('trip-planner');
    Route::get('/llms.txt', [GrowthController::class, 'llms'])->name('llms');
    Route::get('/market/report', [DiscoverController::class, 'report'])->name('market.report');
    Route::get('/market/report.pdf', [DiscoverController::class, 'reportPdf'])->name('market.report.pdf');
    Route::get('/feed.xml', [DiscoverController::class, 'rss'])->name('feed.rss');
    Route::get('/feed.json', [DiscoverController::class, 'json'])->name('feed.json');
    Route::get('/packages', [DiscoverController::class, 'packages'])->name('packages');
    Route::get('/packages/{slug}', [DiscoverController::class, 'package'])->where('slug', '[a-z0-9-]+')->name('packages.show');
    Route::get('/island-events', [DiscoverController::class, 'events'])->name('island-events');
    Route::get('/residency-by-investment', [DiscoverController::class, 'residency'])->name('residency');
    Route::get('/how-to-list', [DiscoverController::class, 'howToList'])->name('how-to-list');
    Route::get('/compare/{pair}', [DiscoverController::class, 'versus'])->where('pair', '[a-z0-9-]+-vs-[a-z0-9-]+')->name('compare.versus');
    Route::post('/questions', [PublicQuestionsController::class, 'store'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('questions.store');
    Route::post('/island/{slug}/viewing', [ViewingBookingController::class, 'store'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('islands.viewing');
    Route::post('/call-request', [CallbackController::class, 'store'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('callback.store');
    Route::get('/scam-alerts', ScamAlertController::class)->name('scam-alerts');
    Route::get('/plans', PlansController::class)->name('plans');
    Route::get('/how-we-verify', [PageController::class, 'howWeVerify'])->name('how-we-verify');
    Route::get('/island/{slug}/brochure', [InfoController::class, 'brochure'])->name('islands.brochure');
    Route::get('/price-changes', [InfoController::class, 'priceChanges'])->name('price-changes');
    Route::get('/sold', [InfoController::class, 'sold'])->name('sold');
    Route::get('/rental-calculator', [InfoController::class, 'yield'])->name('yield');
    Route::get('/directory', [InfoController::class, 'directory'])->name('directory');
    Route::get('/island/{slug}/access', [InfoController::class, 'access'])->name('islands.access');
    Route::get('/stories', [InfoController::class, 'stories'])->name('stories.index');
    Route::get('/stories/{slug}', [InfoController::class, 'story'])->name('stories.show');
    Route::get('/market', [InfoController::class, 'market'])->name('market');
    Route::get('/find-my-island', MatchController::class)->name('matchmaker');
    Route::get('/due-diligence', [PassportController::class, 'checklist'])->name('due-diligence');
});

// Counted by a small beacon (not on page load) so cached pages still register views.
Route::post('/island/{island:slug}/view', function (Island $island) {
    if ($island->status === 'live') {
        app(ViewCounter::class)->hit($island);
    }

    return response()->noContent();
})->middleware('throttle:30,1')->name('islands.view');

Route::post('/island/{island:slug}/enquiry', [EnquiryController::class, 'store'])
    ->middleware(['throttle:6,1', ProtectAgainstSpam::class])->name('enquiries.store');

// For uptime monitors: 200 when healthy, 503 when something that hurts users is broken (including a dead cron job).
Route::get('/health', function (HealthCheck $health) {
    $result = $health->run();

    return response()->json(['status' => $result['ok'] ? 'ok' : 'degraded'] + $result, $result['ok'] ? 200 : 503)->header('Cache-Control', 'no-store');
})->middleware('throttle:60,1')->name('health');

// Browsers post Content-Security-Policy violation reports here (report-only mode); we just log them.
Route::post('/csp-report', function (Request $request) {
    Log::channel('single')->warning('CSP violation', ['report' => mb_substr($request->getContent(), 0, 2000)]);

    return response()->noContent();
})->middleware('throttle:20,1')->withoutMiddleware([PreventRequestForgery::class])->name('csp.report');

// Import reports are private downloads for admins, linked from the import notification (signed, one hour).
Route::get('/admin/import-reports/{file}', function (string $file) {
    abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'admin']) && preg_match('/^[a-z0-9-]+\.csv$/', $file), 403);
    $path = 'imports/reports/'.$file;
    abort_unless(Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->download($path);
})->middleware(['auth', 'signed'])->name('admin.import-report');

// Browser notifications for new islands. No form token: the cached public pages carry none, and all this stores is the browser's own push address.
Route::post('/push/subscribe', [GrowthController::class, 'pushSubscribe'])->middleware('throttle:10,1')->withoutMiddleware([PreventRequestForgery::class])->name('push.subscribe');
Route::post('/push/unsubscribe', [GrowthController::class, 'pushUnsubscribe'])->middleware('throttle:10,1')->withoutMiddleware([PreventRequestForgery::class])->name('push.unsubscribe');
Route::post('/headline-seen', [GrowthController::class, 'headlineSeen'])->middleware('throttle:20,1')->withoutMiddleware([PreventRequestForgery::class])->name('headline.seen');
Route::get('/island/{slug}/viewers', [GrowthController::class, 'viewers'])->middleware('throttle:30,1')->name('islands.viewers');
Route::get('/buyer-guide', [GrowthController::class, 'guide'])->name('buyer-guide');
Route::post('/buyer-guide', [GrowthController::class, 'requestGuide'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('buyer-guide.request');
Route::get('/buyer-guide/download', [GrowthController::class, 'downloadGuide'])->middleware('throttle:10,1')->name('buyer-guide.download');
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/email-preferences', [BuyerMessagesController::class, 'preferences'])->name('email.preferences');
    Route::post('/email-preferences', [BuyerMessagesController::class, 'savePreferences'])->name('email.preferences.save');
    Route::get('/survey', [BuyerMessagesController::class, 'survey'])->name('survey');
    Route::post('/survey', [BuyerMessagesController::class, 'saveSurvey'])->name('survey.save');
});
Route::get('/admin-files/voice-note/{enquiry}', function (Enquiry $enquiry) {
    abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'admin', 'moderator']) && $enquiry->voice_note && Storage::disk('local')->exists($enquiry->voice_note), 404);

    return Storage::disk('local')->response($enquiry->voice_note);
})->middleware('auth')->name('admin.voice-note');
Route::post('/island/{slug}/started', [BuyerMessagesController::class, 'started'])->middleware(['auth', 'throttle:10,1'])->name('islands.started');
Route::post('/saved/email', [SavedIslandsController::class, 'email'])->middleware(['throttle:3,10', ProtectAgainstSpam::class])->name('islands.email');
Route::get('/whatsapp-alerts', [BuyerMessagesController::class, 'whatsapp'])->name('whatsapp-alerts');
Route::post('/whatsapp-alerts', [BuyerMessagesController::class, 'joinWhatsapp'])->middleware(['throttle:5,10', ProtectAgainstSpam::class])->name('whatsapp-alerts.join');
Route::get('/search/photo', [GrowthController::class, 'photoSearch'])->name('islands.photo-search');
Route::post('/search/photo', [GrowthController::class, 'searchByPhoto'])->middleware('throttle:10,1')->name('islands.photo-search.run');
Route::get('/island-value', [GrowthController::class, 'islandValue'])->name('island-value');
Route::post('/island-value', [GrowthController::class, 'requestIslandValue'])->middleware(['throttle:5,10', ProtectAgainstSpam::class])->name('island-value.request');
Route::get('/live-qa', [GrowthController::class, 'liveQa'])->name('live-qa');
Route::post('/live-qa', [GrowthController::class, 'joinLiveQa'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('live-qa.join');
Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('newsletter.subscribe');
Route::middleware(['signed', 'throttle:30,1'])->prefix('deal-outcome/{deal}/{who}')->group(function () {
    Route::get('/', [DealOutcomeController::class, 'show'])->whereIn('who', ['broker', 'buyer'])->name('deal.outcome');
    Route::post('/', [DealOutcomeController::class, 'store'])->whereIn('who', ['broker', 'buyer']);
});
Route::get('/indexnow.txt', [SeoPagesController::class, 'indexNowKey'])->name('indexnow.key');
Route::get('/badge/listed.svg', [SeoPagesController::class, 'badge'])->name('badge.listed');
Route::get('/newsletter/confirm/{subscriber}', [NewsletterController::class, 'confirm'])->middleware('signed')->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->middleware('signed')->name('newsletter.unsubscribe');

// Partner websites: the page that takes applications, and the islands widget a partner frames on its own site.
Route::get('/partners', [PartnerSiteController::class, 'show'])->name('partners');
Route::post('/partners', [PartnerSiteController::class, 'apply'])->middleware(['throttle:3,10', ProtectAgainstSpam::class])->name('partners.apply');
Route::get('/embed/partner/{code}', [PartnerSiteController::class, 'widget'])->where('code', '[a-z0-9-]{3,30}')->middleware('throttle:120,1')->name('partners.widget');

// "List your island in two minutes", from the link in our invitation to a broker the finder found. Each island waits for review.
Route::get('/list-your-island/{lead}', [QuickListingController::class, 'show'])->middleware(['signed', 'throttle:30,1'])->name('quick-listing');
Route::post('/list-your-island/{lead}', [QuickListingController::class, 'store'])->middleware(['signed', 'throttle:6,10'])->name('quick-listing.store');

// The no-thanks link in invitations to brokers and law firms the finder found: a page with a button, then the stop.
Route::get('/outreach/no-thanks/{lead}', [OutreachOptOutController::class, 'show'])->middleware(['signed', 'throttle:30,1'])->name('outreach.no-thanks');
Route::post('/outreach/no-thanks/{lead}', [OutreachOptOutController::class, 'store'])->middleware(['signed', 'throttle:30,1'])->name('outreach.no-thanks.store');

// A lawyer's no-thanks link from our directory invitation.
Route::get('/directory/no-thanks/{provider}', [InfoController::class, 'declineInvite'])->middleware(['signed', 'throttle:30,1'])->name('provider.decline');

// The AI chat box (only answers when switched on and an AI provider is set up).
// Results of sellers' ID checks (Sumsub or Onfido).
Route::post('/webhooks/id-check/{provider}', IdCheckWebhookController::class)->whereIn('provider', ['sumsub', 'onfido'])->middleware('throttle:120,1')->withoutMiddleware([PreventRequestForgery::class])->name('webhooks.id-check');

// Facebook and Instagram webhook (Meta), and "Connect with Facebook" for the owner.
Route::get('/webhooks/meta', [MetaWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('webhooks.meta.verify');
Route::post('/webhooks/meta', [MetaWebhookController::class, 'receive'])->middleware('throttle:600,1')->withoutMiddleware([PreventRequestForgery::class])->name('webhooks.meta');
Route::middleware(['auth', 'role:super_admin|admin'])->group(function () {
    Route::get('/connect/meta', [MetaConnectController::class, 'redirect'])->name('admin.meta.connect');
    Route::get('/connect/meta/callback', [MetaConnectController::class, 'callback'])->name('admin.meta.callback');
});

// WhatsApp Business webhook (Meta). Signed by Meta, so no CSRF token; switched off until the owner connects WhatsApp in Admin.
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:600,1')->withoutMiddleware([PreventRequestForgery::class])->name('webhooks.whatsapp');
Route::post('/agent/chat', AgentChatController::class)->middleware('throttle:10,1')->name('agent.chat');

// A broker's private page, reached only through the signed link we email them. Opening it changes nothing.
Route::middleware(['signed', 'throttle:30,1'])->prefix('broker/{host}')->name('broker.')->group(function () {
    Route::get('/', [BrokerController::class, 'show'])->name('page');
    Route::post('/answer', [BrokerController::class, 'answer'])->name('answer');
    Route::post('/confirm', [BrokerController::class, 'confirm'])->name('confirm');
    Route::post('/accept', [BrokerController::class, 'accept'])->name('accept');
    Route::post('/upload', [BrokerController::class, 'upload'])->name('upload');
    Route::post('/price', [BrokerController::class, 'price'])->name('price');
    Route::post('/sold', [BrokerController::class, 'sold'])->name('sold');
    Route::post('/details', [BrokerController::class, 'details'])->name('details');
    Route::get('/agreement.pdf', [BrokerController::class, 'pdf'])->name('pdf');
});

// A buyer's own status page, reached through a signed link sent by our team.
Route::middleware(['signed', 'throttle:30,1'])->prefix('deal/{deal}')->name('deal.')->group(function () {
    Route::get('/', [BuyerController::class, 'show'])->name('status');
    Route::post('/checklist', [BuyerController::class, 'checklist'])->name('checklist');
    Route::post('/upload', [BuyerController::class, 'upload'])->name('upload');
    Route::get('/review', [BrokerReviewController::class, 'show'])->name('review');
    Route::post('/review', [BrokerReviewController::class, 'store'])->name('review.store');
});

// Back to the staff account after viewing a broker's area.
Route::post('/impersonate/stop', function (Impersonate $impersonate) {
    abort_unless(session()->has('impersonator'), 404);

    return redirect($impersonate->stop() ? '/admin/hosts' : '/');
})->middleware('auth')->name('impersonate.stop');

// Staff see a page as it will look, published or not.
Route::get('/admin/page-preview/{page}', function (Page $page) {
    abort_unless(auth()->user()->can('update', $page), 403);

    return view('guides.show', ['guide' => $page]);
})->middleware('auth')->name('admin.page-preview');

// A full screen slideshow made from a listing's own photos.
Route::get('/island/{slug}/slideshow', function (string $slug) {
    $island = Island::live()->where('slug', $slug)->where('is_private', false)->firstOrFail();
    $photos = $island->getMedia('photos')->take(12)->map(fn ($m) => $m->getUrl('card'))->values();
    abort_if($photos->count() < 2, 404);

    return view('islands.slideshow', ['island' => $island, 'photos' => $photos]);
})->name('islands.slideshow');

// Staff tool: place missing map pins.
Route::middleware('auth')->prefix('staff/pins')->group(function () {
    Route::get('/', [PinController::class, 'show'])->name('staff.pins');
    Route::post('/{island}', [PinController::class, 'store'])->name('staff.pins.store');
});

Route::get('/private/{island}', function (Island $island) {
    session()->push('unlocked_islands', $island->id);

    return redirect()->route('islands.show', $island->slug);
})->middleware('signed')->name('islands.private');
Route::get('/compare', [CompareController::class, 'index'])->name('compare');
Route::get('/currency/{code}', CurrencyController::class)->name('currency');
Route::get('/units/{unit}', function (string $unit) {
    abort_unless(in_array($unit, Area::UNITS, true), 404);
    session(['units' => $unit]);

    return back();
})->name('units');

Route::get('/islands-near', NearbyController::class)->name('islands.near');
Route::get('/locale/{code}', function (string $code) {
    abort_unless(in_array($code, config('app.supported_locales'), true), 404);
    session(['locale' => $code]);

    return back();
})->name('locale');

Route::get('/host/renew/{island}', RenewLinkController::class)->middleware(['signed', 'throttle:20,1'])->name('host.renew-link');
Route::get('/host/become', [BecomeHostController::class, 'show'])->name('host.become');

Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor');
Route::post('/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('two-factor.verify');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset-password', ['token' => $token, 'email' => request('email')]))->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    if (config('services.google.client_id')) {
        Route::get('/auth/google', [SocialAuthController::class, 'redirect'])->name('auth.google');
        Route::get('/auth/google/callback', [SocialAuthController::class, 'callback']);
    }
});

Route::middleware('auth')->group(function () {
    Route::get('/account/security', [TwoFactorController::class, 'show'])->name('security.show');
    Route::post('/account/security/start', [TwoFactorController::class, 'start'])->name('security.start');
    Route::post('/account/security/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('security.confirm');
    Route::post('/account/security/disable', [TwoFactorController::class, 'disable'])->middleware('throttle:5,1')->name('security.disable');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/documents', [DocumentRoomController::class, 'index'])->name('documents.index');
    Route::post('/island/{slug}/documents', [DocumentRoomController::class, 'store'])->middleware('throttle:10,60')->name('documents.request');
    Route::post('/documents/{documentRequest}/decide', [DocumentRoomController::class, 'decide'])->name('documents.decide');
    Route::get('/documents/{documentRequest}/{media}', [DocumentRoomController::class, 'download'])->whereNumber('media')->name('documents.download');
    Route::get('/account/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::get('/account/searches', [SavedSearchController::class, 'index'])->name('searches.index');
    Route::post('/account/searches', [SavedSearchController::class, 'store'])->name('searches.store');
    Route::patch('/account/searches/{id}', [SavedSearchController::class, 'frequency'])->name('searches.frequency');
    Route::delete('/account/searches/{id}', [SavedSearchController::class, 'destroy'])->name('searches.destroy');
    Route::patch('/account/favourites/{island:slug}/note', [FavouriteController::class, 'note'])->name('favourites.note');
    Route::patch('/account/price-alerts', [FavouriteController::class, 'priceAlerts'])->name('favourites.alerts');
    Route::post('/island/{island:slug}/favourite', [FavouriteController::class, 'toggle'])->name('favourites.toggle');
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::get('/account/trips/{enquiry}', [AccountController::class, 'trip'])->name('account.trip');
    Route::get('/account/enquiries', [AccountController::class, 'enquiries'])->name('account.enquiries');
    Route::post('/account/wanted/{post}/close', [AccountController::class, 'closeWanted'])->whereNumber('post')->middleware('throttle:10,1')->name('account.wanted.close');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/account/export', [AccountController::class, 'export'])->name('account.export');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::post('/island/{island:slug}/review', [ReviewController::class, 'store'])->name('reviews.store');

    // "Ask us": the agent answers first, our team takes over in the same chat.
    Route::get('/account/assistant', [AccountChatController::class, 'show'])->name('account.assistant');
    Route::get('/account/assistant/messages', [AccountChatController::class, 'messages'])->middleware('throttle:60,1')->name('account.assistant.messages');
    Route::post('/account/assistant', [AccountChatController::class, 'store'])->middleware('throttle:10,1')->name('account.assistant.store');

    // Each deal's private chat, for the buyer, the host or broker, the partner firm and our team.
    Route::get('/account/deals', [DealRoomController::class, 'index'])->name('deals.index');
    Route::get('/account/deals/{deal}', [DealRoomController::class, 'show'])->name('deals.show');
    Route::get('/account/deals/{deal}/messages', [DealRoomController::class, 'messages'])->middleware('throttle:60,1')->name('deals.messages');
    Route::post('/account/deals/{deal}/messages', [DealRoomController::class, 'store'])->middleware('throttle:20,1')->name('deals.messages.store');
    Route::post('/account/deals/{deal}/messages/{message}/report', [DealRoomController::class, 'report'])->middleware('throttle:10,1')->name('deals.messages.report');
    Route::post('/account/deals/{deal}/block/{user}', [DealRoomController::class, 'block'])->middleware('throttle:10,1')->name('deals.block');
    Route::post('/account/deals/{deal}/intake', [DealRoomController::class, 'intake'])->middleware('throttle:10,1')->name('deals.intake');
    Route::post('/account/deals/{deal}/meeting', [DealRoomController::class, 'meeting'])->middleware('throttle:5,1')->name('deals.meeting');
    Route::get('/account/deals/{deal}/files/{message}', [DealRoomController::class, 'file'])->middleware('throttle:30,1')->name('deals.file');
    Route::post('/account/deals/{deal}/viewing', [DealRoomController::class, 'viewing'])->middleware('throttle:5,1')->name('deals.viewing');
    Route::get('/account/deals/{deal}/pack', [DealRoomController::class, 'pack'])->name('deals.pack');
    Route::get('/partner', [PartnerController::class, 'show'])->middleware('partner')->name('partner.dashboard');
    Route::post('/partner/profile', [PartnerController::class, 'update'])->middleware(['partner', 'throttle:10,1'])->name('partner.profile');

    Route::post('/host/apply', [BecomeHostController::class, 'apply'])->name('host.apply');

    Route::middleware('host')->prefix('host')->name('host.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/photo', [PhotoController::class, 'store'])->middleware('throttle:10,1')->name('photo.store');
        Route::delete('/photo', [PhotoController::class, 'destroy'])->name('photo.destroy');
        Route::post('/islands', [IslandWizardController::class, 'create'])->name('islands.create');
        Route::get('/islands/{island}/wizard/{step}', [IslandWizardController::class, 'show'])->whereNumber('step')->name('islands.wizard');
        Route::post('/islands/{island}/wizard/{step}', [IslandWizardController::class, 'save'])->whereNumber('step')->name('islands.wizard.save');
        Route::post('/islands/{island}/submit', [IslandWizardController::class, 'submit'])->name('islands.submit');
        Route::post('/islands/{island}/status', [IslandWizardController::class, 'status'])->name('islands.status');
        Route::delete('/islands/{island}/media/{media}', [IslandWizardController::class, 'destroyMedia'])->name('islands.media.destroy');
        Route::get('/islands/{island}/documents/{media}', [IslandWizardController::class, 'document'])->name('islands.documents.download');
        Route::get('/islands/{island}/availability', [AvailabilityController::class, 'index'])->name('availability');
        Route::post('/islands/{island}/availability', [AvailabilityController::class, 'store'])->name('availability.store');
        Route::delete('/islands/{island}/availability/{block}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');
        Route::post('/islands/{island}/seasons', [AvailabilityController::class, 'storeSeason'])->name('seasons.store');
        Route::delete('/islands/{island}/seasons/{season}', [AvailabilityController::class, 'destroySeason'])->name('seasons.destroy');
        Route::post('/islands/{island}/feeds', [AvailabilityController::class, 'storeFeed'])->middleware('throttle:10,1')->name('feeds.store');
        Route::post('/islands/{island}/feeds/{feed}/sync', [AvailabilityController::class, 'syncFeed'])->middleware('throttle:10,1')->name('feeds.sync');
        Route::delete('/islands/{island}/feeds/{feed}', [AvailabilityController::class, 'destroyFeed'])->name('feeds.destroy');
        Route::get('/islands/{island}/tour', [TourController::class, 'index'])->name('tour');
        Route::post('/islands/{island}/tour', [TourController::class, 'settings'])->name('tour.settings');
        Route::post('/islands/{island}/tour/scenes', [TourController::class, 'scenes'])->name('tour.scenes');
        Route::post('/islands/{island}/tour/panoramas', [TourController::class, 'storePanorama'])->middleware('throttle:20,1')->name('tour.panoramas.store');
        Route::patch('/islands/{island}/tour/panoramas/{panorama}', [TourController::class, 'updatePanorama'])->name('tour.panoramas.update');
        Route::delete('/islands/{island}/tour/panoramas/{panorama}', [TourController::class, 'destroyPanorama'])->name('tour.panoramas.destroy');
        Route::post('/islands/{island}/updates', [TourController::class, 'storeUpdate'])->middleware('throttle:20,1')->name('updates.store');
        Route::delete('/islands/{island}/updates/{media}', [TourController::class, 'destroyUpdate'])->whereNumber('media')->name('updates.destroy');
        Route::post('/islands/{island}/tour/labels', [TourController::class, 'storeLabel'])->name('tour.labels.store');
        Route::delete('/islands/{island}/tour/labels/{index}', [TourController::class, 'destroyLabel'])->whereNumber('index')->name('tour.labels.destroy');
        Route::post('/islands/{island}/tour/model', [TourController::class, 'storeModel'])->middleware('throttle:10,1')->name('tour.model.store');
        Route::delete('/islands/{island}/tour/model', [TourController::class, 'destroyModel'])->name('tour.model.destroy');
        Route::get('/plan', [PlanController::class, 'index'])->name('plan');
        Route::post('/plan/request', [PlanController::class, 'request'])->middleware('throttle:10,1')->name('plan.request');
        Route::get('/enquiries', [EnquiryInboxController::class, 'index'])->name('enquiries');
        Route::patch('/enquiries/{enquiry}', [EnquiryInboxController::class, 'update'])->name('enquiries.update');
        Route::post('/enquiries/{enquiry}/reply', [EnquiryInboxController::class, 'reply'])->middleware('throttle:30,1')->name('enquiries.reply');
        Route::get('/questions', [App\Http\Controllers\Host\QuestionController::class, 'index'])->name('questions');
        Route::post('/questions/{question}', [App\Http\Controllers\Host\QuestionController::class, 'answer'])->name('questions.answer');
        Route::delete('/questions/{question}', [App\Http\Controllers\Host\QuestionController::class, 'hide'])->name('questions.hide');
        Route::get('/import', [ImportController::class, 'show'])->name('import');
        Route::get('/import/template', [ImportController::class, 'template'])->name('import.template');
        Route::post('/import', [ImportController::class, 'store'])->middleware('throttle:6,1')->name('import.store');
        Route::post('/reply-templates', [EnquiryInboxController::class, 'storeTemplate'])->name('templates.store');
        Route::delete('/reply-templates/{template}', [EnquiryInboxController::class, 'destroyTemplate'])->name('templates.destroy');
        Route::post('/islands/{island}/media/{media}/{move}', [IslandWizardController::class, 'orderPhoto'])->whereIn('move', ['up', 'down', 'cover'])->name('islands.media.order');
    });
});

// Must stay last: any single-segment slug may be a CMS page; unknown ones 404 (or redirect via the redirects table).
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->middleware(CacheResponse::class)->name('page');
