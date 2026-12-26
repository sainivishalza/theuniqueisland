<?php

namespace App\Actions\Mail;

use App\Mail\EnquiryConfirmation;
use App\Mail\EnquiryReceived;
use App\Mail\EnquiryReplyMail;
use App\Mail\IslandList;
use App\Models\MailMessage;
use App\Notifications;
use App\Support\MailText;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Str;

/**
 * Files the automatic emails to buyers, hosts and brokers, so they show in the same chat as the replies.
 * Mail written through BrokerMail (admin, AI agent, outreach) is already filed there and is not listed here.
 * Sign-in links, newsletters and staff notices are deliberately left out.
 */
class RecordSentMail
{
    private const KEEP = [
        EnquiryConfirmation::class, EnquiryReceived::class, EnquiryReplyMail::class, IslandList::class,
        Notifications\BrokerReviewRequest::class, Notifications\BuyerNote::class, Notifications\DealMessageWaiting::class,
        Notifications\DocumentsExpiring::class, Notifications\EnquiryFollowUp::class, Notifications\EnquiryUnanswered::class,
        Notifications\HostApproved::class, Notifications\IntroductionSlip::class, Notifications\IslandSoldAlternatives::class,
        Notifications\IslandStatusChanged::class, Notifications\ListingExpired::class, Notifications\ListingExpiring::class,
        Notifications\NewIslandMatches::class, Notifications\OutcomeQuestion::class, Notifications\PartnerMeetingRequested::class,
        Notifications\PartnerSiteApproved::class, Notifications\PlanActivated::class, Notifications\PlanEnding::class,
        Notifications\PostStayCheckIn::class, Notifications\PriceDropped::class, Notifications\QuestionAsked::class,
        Notifications\ReviewInvitation::class, Notifications\TeamAnsweredChat::class, Notifications\ViewingRequested::class,
        Notifications\WantedReply::class,
    ];

    public function __construct(private BrokerMail $mail) {}

    public function handle(MessageSent $event): void
    {
        if (! in_array($event->data['__laravel_notification'] ?? $event->data['__laravel_mailable'] ?? null, self::KEEP, true)) {
            return;
        }
        // Filing must never stop or repeat the sending.
        rescue(function () use ($event) {
            $message = $event->message;
            $body = (string) ($message->getTextBody() ?: html_entity_decode(strip_tags((string) preg_replace('~<(style|head)\b.*?</\1>~is', '', (string) $message->getHtmlBody()))));
            // A signed link acts as its owner, so it is never kept.
            $body = (string) preg_replace('~https?://[^\s<>()"\']*signature=[^\s<>()"\']*~', '[private link]', MailText::clean($body));
            foreach ($message->getTo() as $to) {
                $email = Str::lower($to->getAddress());
                if (in_array($email, MailMessage::siteAddresses(), true)) {
                    continue;
                }
                MailMessage::create([
                    'host_id' => $this->mail->hostFor($email)?->id, 'direction' => 'out', 'auto' => true, 'email' => Str::limit($email, 158, ''),
                    'subject' => Str::limit((string) $message->getSubject(), 250, ''), 'body' => Str::limit($body, 20000, ''), 'read_at' => now(), 'sent_at' => now(),
                ]);
            }
        });
    }
}
