<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\EmailPreference;
use App\Models\Enquiry;
use App\Models\EnquiryStart;
use App\Models\Island;
use App\Models\NewsletterSubscriber;
use App\Models\SurveyAnswer;
use App\Models\WhatsappSubscriber;
use App\Rules\Turnstile;
use App\Settings\IntegrationSettings;
use Illuminate\Http\Request;

/** The buyer-side pages behind our emails: choosing which emails to get, the one-question survey, and WhatsApp island alerts. */
class BuyerMessagesController extends Controller
{
    public function preferences(Request $request)
    {
        $email = $this->email($request);

        return view('buyer.preferences', ['email' => $email, 'pref' => EmailPreference::firstOrNew(['email' => $email])]);
    }

    public function savePreferences(Request $request)
    {
        $email = $this->email($request);
        $all = $request->boolean('unsubscribe_all');
        $values = collect(array_keys(EmailPreference::KINDS))->mapWithKeys(fn ($k) => [$k => ! $all && $request->boolean($k)])->all();
        EmailPreference::updateOrCreate(['email' => $email], $values + ['unsubscribed_all_at' => $all ? now() : null]);
        if ($all || ! $values['island_alerts']) {
            NewsletterSubscriber::where('email', $email)->whereNull('unsubscribed_at')->update(['unsubscribed_at' => now()]);
        }

        return back()->with('status', 'Saved. We will only send you what you chose.');
    }

    public function survey(Request $request)
    {
        [$deal, $enquiry] = $this->surveyTarget($request);

        return view('buyer.survey', ['done' => SurveyAnswer::where($deal ? 'deal_id' : 'enquiry_id', ($deal ?? $enquiry)->id)->exists()]);
    }

    public function saveSurvey(Request $request)
    {
        [$deal, $enquiry] = $this->surveyTarget($request);
        $data = $request->validate(['reason' => 'required|in:'.implode(',', array_keys(SurveyAnswer::REASONS)), 'note' => 'nullable|string|max:2000']);
        SurveyAnswer::firstOrCreate([$deal ? 'deal_id' : 'enquiry_id' => ($deal ?? $enquiry)->id], $data);

        return back()->with('status', 'Thank you. This helps us show better islands.');
    }

    /** A signed-in buyer started typing in an island's enquiry form: remembered once, for one reminder if the message is never sent. */
    public function started(Request $request, string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        EnquiryStart::firstOrCreate(['user_id' => $request->user()->id, 'island_id' => $island->id], ['started_at' => now()]);

        return response()->noContent();
    }

    public function whatsapp(IntegrationSettings $settings)
    {
        abort_unless($settings->whatsapp_broadcast, 404);

        return view('buyer.whatsapp');
    }

    public function joinWhatsapp(Request $request, IntegrationSettings $settings)
    {
        abort_unless($settings->whatsapp_broadcast, 404);
        $data = $request->validate(['phone' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{8,20}$/'], 'consent' => 'accepted', 'cf-turnstile-response' => [new Turnstile]]);
        WhatsappSubscriber::updateOrCreate(['phone' => preg_replace('/\D/', '', $data['phone'])], ['locale' => app()->getLocale(), 'confirmed_at' => now(), 'unsubscribed_at' => null]);

        return back()->with('status', 'Done. New islands will come to your WhatsApp once a week. Reply STOP at any time to end them.');
    }

    private function email(Request $request): string
    {
        $email = mb_strtolower(trim((string) $request->query('email')));
        abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL), 404);

        return $email;
    }

    /** @return array{0: ?Deal, 1: ?Enquiry} */
    private function surveyTarget(Request $request): array
    {
        $deal = $request->query('deal') ? Deal::find((int) $request->query('deal')) : null;
        $enquiry = $deal ? null : ($request->query('enquiry') ? Enquiry::find((int) $request->query('enquiry')) : null);
        abort_unless($deal || $enquiry, 404);

        return [$deal, $enquiry];
    }
}
