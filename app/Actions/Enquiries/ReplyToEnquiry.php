<?php

namespace App\Actions\Enquiries;

use App\Mail\EnquiryReplyMail;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * A host answers an enquiry from the dashboard: the reply is stored with the enquiry (so the conversation is kept),
 * the visitor is emailed, and a new enquiry becomes "contacted".
 *
 * Interface: `(enquiry, host user, body, shareEmail) -> EnquiryReply`.
 * The visitor's email address is already known to the host (they typed it into the form). The HOST's address is shared only when the host
 * chooses to (`shareEmail`): it becomes the Reply-To of the email, so the visitor can answer directly. Otherwise the visitor has to use the site.
 */
class ReplyToEnquiry
{
    public function __invoke(Enquiry $enquiry, User $host, string $body, bool $shareEmail = true): EnquiryReply
    {
        $reply = $enquiry->replies()->create(['user_id' => $host->id, 'body' => trim($body), 'shared_email' => $shareEmail]);

        if ($enquiry->status === 'new') {
            $enquiry->update(['status' => 'contacted']);
        }

        Mail::to($enquiry->email)->queue(new EnquiryReplyMail($reply, $shareEmail ? $host->email : null));

        return $reply;
    }
}
