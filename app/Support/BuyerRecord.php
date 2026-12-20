<?php

namespace App\Support;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\MailMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Everything held about one buyer's address: enquiries, deals, mail and the files that came with it. */
class BuyerRecord
{
    /** @return array{email: string, enquiries: Collection, deals: Collection, mail: Collection} */
    public static function for(string $email): array
    {
        $email = Str::lower(trim($email));

        return [
            'email' => $email,
            'enquiries' => Enquiry::with('island')->whereRaw('lower(email) = ?', [$email])->latest()->limit(50)->get(),
            'deals' => Deal::with('island')->whereRaw('lower(buyer_email) = ?', [$email])->latest()->limit(50)->get(),
            'mail' => MailMessage::where('email', $email)->latest('sent_at')->limit(50)->get(),
        ];
    }
}
