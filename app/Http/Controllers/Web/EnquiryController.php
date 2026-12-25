<?php

namespace App\Http\Controllers\Web;

use App\Actions\Enquiries\SubmitEnquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Models\Island;
use App\Models\Task;
use App\Settings\PanelSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, Island $island, SubmitEnquiry $submit)
    {
        abort_unless($island->status === 'live', 404);

        $data = Arr::except($request->validated(), ['also', 'claim']);
        $claim = $data['type'] === 'report' && $request->boolean('claim');
        if ($claim) {
            $data['message'] = "THIS IS MY LISTING (claim). Check they are who they say before changing the host.\n\n".$data['message'];
        }
        $submit($island, $data, $request->user());
        if ($claim) {
            Task::firstOrCreate(['done_at' => null, 'title' => Str::limit('Listing claimed by '.$data['email'].': '.$island->getTranslation('title', 'en'), 200, '')], ['due_on' => today()]);
        }

        // The buyer ticked similar islands: the same message goes to each, saying which island they were reading.
        if (app(PanelSettings::class)->enquiry_similar && ($data['type'] ?? null) === 'buy' && $request->filled('also')) {
            $note = "\n\n(Sent while reading about \"{$island->title}\", asking about similar islands too.)";
            Island::live()->where('is_private', false)->whereIn('slug', (array) $request->validated('also'))->whereKeyNot($island->id)->limit(3)->get()
                ->each(fn (Island $other) => $submit($other, array_merge(Arr::except($data, ['voice_note']), ['message' => $data['message'].$note]), $request->user()));
        }

        return back()->with('status', 'Thank you. Your enquiry has been sent and the host will reply by email.');
    }
}
