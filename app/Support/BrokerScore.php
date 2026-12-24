<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Host;
use App\Models\MailMessage;
use Illuminate\Support\Carbon;

/**
 * A broker's scorecard for the owner: live listings, buyer enquiries in the last 90 days, how fast they answer our emails,
 * and whether they gave permission to list. Facts only, for Admin; brokers never see it.
 */
class BrokerScore
{
    /** @return array{live: int, enquiries: int, reply_hours: float|null, permission: string} */
    public static function for(Host $host): array
    {
        $email = $host->user?->email;
        $replyHours = null;
        if ($email) {
            $out = MailMessage::where('direction', 'out')->where('email', strtolower($email))->where('sent_at', '>=', now()->subDays(90))->orderBy('sent_at')->get(['sent_at']);
            $in = MailMessage::where('direction', 'in')->where('email', strtolower($email))->where('sent_at', '>=', now()->subDays(90))->orderBy('sent_at')->get(['sent_at']);
            $waits = $out->map(fn ($o) => ($r = $in->first(fn ($i) => Carbon::parse($i->sent_at)->gt($o->sent_at))) ? Carbon::parse($o->sent_at)->diffInMinutes($r->sent_at, true) / 60 : null)->filter();
            $replyHours = $waits->isNotEmpty() ? round($waits->avg(), 1) : null;
        }

        return [
            'live' => $host->islands()->where('status', 'live')->count(),
            'enquiries' => Enquiry::whereIn('island_id', $host->islands()->select('id'))->where('created_at', '>=', now()->subDays(90))->count(),
            'reply_hours' => $replyHours,
            'permission' => (string) ($host->permission_status ?? 'unknown'),
        ];
    }

    public static function line(Host $host): string
    {
        $s = self::for($host);

        return $s['live'].' live · '.$s['enquiries'].' enquiries in 90 days · replies in '.($s['reply_hours'] === null ? 'no replies yet' : $s['reply_hours'].' h').' · permission '.$s['permission'];
    }
}
