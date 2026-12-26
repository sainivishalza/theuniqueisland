<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\WantedPost;
use App\Settings\PanelSettings;
use App\Support\ListingQuality;
use App\Support\ViewCounter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ViewCounter $counter)
    {
        $host = $request->user()->host;
        if ($host->is_broker) {
            $host->load('deals.island');
        }

        $islands = $host->islands()->withCount(['enquiries', 'favouritedBy'])->with('media')->latest()->get();

        $quality = app(ListingQuality::class);
        $minPhotos = IslandWizardController::MIN_PHOTOS;

        // Buyers on the island wanted board looking for the kind of island this host lists, in the same countries or anywhere.
        $live = $islands->whereIn('status', ['live', 'pending']);
        $wanted = app(PanelSettings::class)->host_wanted_matches && $live->isNotEmpty()
            ? WantedPost::onBoard()->whereIn('listing_type', $live->flatMap(fn ($i) => $i->listing_type === 'both' ? ['sale', 'rent'] : [$i->listing_type])->unique()->all())
                ->where(fn ($q) => $q->whereNull('country_code')->orWhereIn('country_code', $live->pluck('country_code')->filter()->unique()->all()))->count()
            : 0;

        return view('host.dashboard', [
            'wanted' => $wanted,
            'host' => $host,
            'referral' => ['url' => route('host.become', ['ref' => $request->user()->referralCode()]), 'total' => $host->referrals()->count(), 'approved' => $host->referrals()->where('status', 'approved')->count()],
            'series' => $counter->series($islands->pluck('id')->all()),
            'counter' => $counter,
            'quality' => $islands->mapWithKeys(fn ($i) => [$i->id => $quality->assess($i)]),
            'checklist' => [
                'Write a short bio on your host profile' => filled($host->bio),
                'Add your first island' => $islands->isNotEmpty(),
                "Upload at least {$minPhotos} photos" => $islands->contains(fn ($i) => $i->media->where('collection_name', 'photos')->count() >= $minPhotos),
                'Upload ownership documents' => $islands->contains(fn ($i) => $i->media->where('collection_name', 'documents')->isNotEmpty()),
                'Submit a listing for review' => $islands->contains(fn ($i) => in_array($i->status, ['pending', 'live', 'paused', 'sold', 'expired'], true)),
            ],
            'islands' => $islands,
            // A link each broker can give their own buyers; an enquiry through it is marked as theirs.
            'buyerLinks' => $islands->where('status', 'live')->mapWithKeys(fn ($i) => [$i->getTranslation('title', app()->getLocale()) => route('islands.show', ['slug' => $i->slug, 'ref' => 'host-'.$host->id])]),
            'stats' => [
                'views' => $islands->sum('views'),
                'enquiries' => $islands->sum('enquiries_count'),
                'favourites' => $islands->sum('favourited_by_count'),
                'new_enquiries' => $host->islands()->withCount(['enquiries as new_count' => fn ($q) => $q->where('status', 'new')])->get()->sum('new_count'),
            ],
        ]);
    }
}
