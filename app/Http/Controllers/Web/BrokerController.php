<?php

namespace App\Http\Controllers\Web;

use App\Actions\Mail\BrokerMail;
use App\Actions\Mail\ReceiveUpload;
use App\Http\Controllers\Controller;
use App\Models\Host;
use App\Models\MailMessage;
use App\Models\PriceProposal;
use App\Models\Task;
use App\Support\Agreement;
use App\Support\Currency;
use App\Support\MissingDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The broker's private page, reached only through a signed link from our email. Every route is behind the signed middleware. */
class BrokerController extends Controller
{
    public function __construct(private BrokerMail $mail) {}

    public function show(Host $host): View
    {
        $this->speak($host);
        $host->opened_at ?? $host->forceFill(['opened_at' => now()])->saveQuietly();

        return view('broker.page', [
            'host' => $host,
            'islands' => $host->islands()->with('country')->orderBy('country_code')->get(),
            'missing' => MissingDetails::for($host),
            'terms' => $host->commission_percent !== null && $host->rent_commission_percent !== null ? Agreement::lines($host) : null,
            'links' => collect(['answer', 'confirm', 'accept', 'pdf', 'upload', 'price', 'details', 'sold'])->mapWithKeys(fn (string $name) => [$name => $this->mail->link($host, 'broker.'.$name)]),
        ]);
    }

    public function answer(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        $answer = $request->validate(['answer' => ['required', Rule::in(['yes', 'no'])]])['answer'];
        $host->update(['permission_status' => $answer === 'yes' ? 'agreed' : 'refused', 'permission_at' => now()]);
        $hidden = 0;
        if ($answer === 'no') {
            foreach ($host->islands()->where('status', 'live')->get() as $island) {
                $island->update(['status' => 'paused']);
                $hidden++;
            }
        }
        $this->note($host, $answer === 'yes' ? 'Permission given' : 'Permission refused', $answer === 'yes'
            ? $host->display_name.' agreed to the listings through their private page.'
            : $host->display_name." refused. {$hidden} island(s) were hidden.");

        return redirect()->to($this->mail->link($host))->with('status', $answer === 'yes' ? __('Thank you. Your listings stay on the site.') : __('Done. Your listings have been removed from the public site.'));
    }

    public function confirm(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        $changes = trim((string) ($request->validate(['changes' => ['nullable', 'string', 'max:3000']])['changes'] ?? ''));
        $host->update(['availability_confirmed_at' => now()]);
        $this->note($host, $changes === '' ? 'Availability confirmed' : 'Listing changes reported', $changes === '' ? $host->display_name.' confirmed all listings and prices.' : $changes);

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. We have your answer.'));
    }

    public function sold(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        $island = $host->islands()->findOrFail($request->validate(['island' => ['required', 'integer']])['island']);
        // Paused, not marked sold: staff confirm it, and a mistake is undone in one click.
        if ($island->status === 'live') {
            $island->update(['status' => 'paused']);
        }
        $title = $island->getTranslation('title', 'en');
        Task::firstOrCreate(['host_id' => $host->id, 'done_at' => null, 'title' => Str::limit('Broker says sold: '.$title, 200, '')], ['due_on' => today()]);
        $this->note($host, 'Sold: '.$title, $host->display_name.' says this island is sold. It is paused until you confirm.');

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. The listing is off the site while we check.'));
    }

    public function accept(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        abort_if($host->agreement_accepted_at || $host->commission_percent === null || $host->rent_commission_percent === null, 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'agree' => ['accepted'], 'drawing' => ['nullable', 'string', 'max:200000', 'starts_with:data:image/png;base64,']]);
        $name = $data['name'];
        // Kept only if it really is a picture of the expected kind and size.
        if ($png = base64_decode(substr((string) ($data['drawing'] ?? ''), 22), true)) {
            $size = @getimagesizefromstring($png);
            if ($size && $size[2] === IMAGETYPE_PNG && $size[0] <= 1200 && $size[1] <= 500) {
                Storage::disk('local')->put($path = 'signatures/host-'.$host->id.'-'.Str::random(20).'.png', $png);
                $host->agreement_signature = $path;
            }
        }
        $host->update(['agreement_accepted_at' => now(), 'agreement_accepted_name' => $name, 'agreement_signed_on' => now(), 'agreement_ref' => 'ONLINE-'.$host->id.'-'.now()->format('Ymd')]);
        $this->note($host, 'Commission agreement accepted', $name.' accepted: '.implode(' ', Agreement::lines($host)));

        if ($email = $host->user?->email) {
            $path = 'mail-attachments/out/agreement-'.$host->id.'-'.Str::random(12).'.pdf';
            Storage::disk('local')->put($path, Agreement::pdf($host));
            try {
                $this->mail->send($email, __('Your commission agreement with The Unique Island'), __('Thank you. A copy of the agreement you accepted is attached.')."\n\nThe Unique Island", [['path' => $path, 'name' => 'commission-agreement.pdf']]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. The agreement is accepted.'));
    }

    public function upload(Request $request, ReceiveUpload $receive, Host $host): RedirectResponse
    {
        $this->speak($host);
        $request->validate(ReceiveUpload::RULES);
        $receive($request->file('files'), (string) $host->user?->email, $host->display_name, $host->id);

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. We received your files.'));
    }

    public function price(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        $data = $request->validate(['island' => ['required', 'integer'], 'price' => ['required', 'numeric', 'min:1', 'max:1000000000000']]);
        // Only the broker's own listings; a second proposal replaces the one still waiting.
        $island = $host->islands()->findOrFail($data['island']);
        PriceProposal::updateOrCreate(['island_id' => $island->id, 'status' => 'waiting'], ['host_id' => $host->id, 'old_price' => $island->sale_price, 'new_price' => $data['price'], 'currency' => $island->sale_currency ?: 'USD']);
        $this->note($host, 'Price change proposed', $island->getTranslation('title', 'en').': '.($island->sale_currency ?: 'USD').' '.number_format((float) $data['price']));

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. We will check the new price before it changes on the site.'));
    }

    public function details(Request $request, Host $host): RedirectResponse
    {
        $this->speak($host);
        $data = $request->validate(['island' => ['required', 'integer'], 'price' => ['nullable', 'numeric', 'min:1', 'max:1000000000000'], 'currency' => ['nullable', Rule::in(Currency::SUPPORTED)],
            'position' => ['nullable', 'string', 'max:80', 'regex:/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/']]);
        $island = $host->islands()->findOrFail($data['island']);
        $title = $island->getTranslation('title', 'en');
        // Nothing changes on the public page until staff approve the price and check the position.
        if (! empty($data['price'])) {
            PriceProposal::updateOrCreate(['island_id' => $island->id, 'status' => 'waiting'], ['host_id' => $host->id, 'old_price' => $island->sale_price, 'new_price' => $data['price'], 'currency' => $data['currency'] ?? 'USD']);
            $this->note($host, 'Price sent for '.$title, ($data['currency'] ?? 'USD').' '.number_format((float) $data['price']));
        }
        if (! empty($data['position'])) {
            [$lat, $lng] = array_map('floatval', explode(',', $data['position']));
            if (abs($lat) <= 90 && abs($lng) <= 180) {
                $island->update(['proposed_lat' => $lat, 'proposed_lng' => $lng]);
                $this->note($host, 'Map position sent for '.$title, $lat.', '.$lng.' (check it under Islands, Place missing pins)');
            }
        }

        return redirect()->to($this->mail->link($host))->with('status', __('Thank you. We will check it before it appears on the site.'));
    }

    public function pdf(Host $host): Response
    {
        abort_if($host->commission_percent === null || $host->rent_commission_percent === null, 404);

        return response(Agreement::pdf($host), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="commission-agreement.pdf"']);
    }

    private function speak(Host $host): void
    {
        if ($host->language !== 'en') {
            app()->setLocale($host->language);
        }
    }

    /** What the broker did shows up in the admin inbox. */
    private function note(Host $host, string $subject, string $body): void
    {
        MailMessage::create(['host_id' => $host->id, 'direction' => 'in', 'email' => Str::lower((string) $host->user?->email), 'name' => $host->display_name, 'subject' => $subject, 'body' => $body, 'sent_at' => now()]);
    }
}
