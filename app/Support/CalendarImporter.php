<?php

namespace App\Support;

use App\Models\IslandAvailability;
use App\Models\IslandCalendarFeed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Imports the booked dates of an island from an iCal link (Airbnb, Booking, Google Calendar...) so the two calendars agree.
 *
 * Interface: `problem(url) -> ?string` (why a link is refused), `sync(feed) -> int` (dates imported; keeps the old dates and records the error on failure),
 * `parse(ics) -> array of [from, to]`. The server fetches whatever address a host types, so the address is strictly checked:
 * https only, no login in the address, the normal port, and every IP it resolves to must be public (no localhost, private networks or cloud metadata addresses).
 * The connection is pinned to the checked IP, redirects are not followed, and the answer is size-limited.
 */
class CalendarImporter
{
    public const MAX_BYTES = 2_000_000;

    public const MAX_EVENTS = 500;

    public function problem(string $url): ?string
    {
        $parts = parse_url($url);

        if (strlen($url) > 500 || ! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return 'Use a full https:// link.';
        }

        if (isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            return 'The link may not contain a login or a custom port.';
        }

        return $this->publicIps($parts['host']) === [] ? 'That address cannot be used (it must be a public website).' : null;
    }

    /** @return array<int, string> the host's IPs, or [] when any of them is not a public address */
    private function publicIps(string $host): array
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return [];
            }
        }

        return $ips;
    }

    public function sync(IslandCalendarFeed $feed): int
    {
        try {
            if ($problem = $this->problem($feed->url)) {
                throw new \RuntimeException($problem);
            }

            $host = parse_url($feed->url, PHP_URL_HOST);
            $ip = $this->publicIps($host)[0];

            $response = Http::timeout(10)->withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ip}"]]])->get($feed->url);

            if (! $response->successful() || strlen($response->body()) > self::MAX_BYTES || ! str_contains($response->body(), 'BEGIN:VCALENDAR')) {
                throw new \RuntimeException('The link did not return a calendar.');
            }

            $ranges = $this->parse($response->body());
        } catch (Throwable $e) {
            $feed->update(['last_error' => mb_substr($e instanceof \RuntimeException ? $e->getMessage() : 'Could not reach the calendar.', 0, 200)]);

            return 0;
        }

        IslandAvailability::where('feed_id', $feed->id)->delete();
        foreach ($ranges as [$from, $to]) {
            IslandAvailability::create(['island_id' => $feed->island_id, 'feed_id' => $feed->id, 'date_from' => $from, 'date_to' => $to, 'status' => 'booked']);
        }
        $feed->update(['last_synced_at' => now(), 'last_error' => null]);

        return count($ranges);
    }

    /** @return array<int, array{0: string, 1: string}> inclusive [from, to] dates of future events */
    public function parse(string $ics): array
    {
        $ics = preg_replace("/\r?\n[ \t]/", '', str_replace("\r\n", "\n", $ics)); // unfold wrapped lines
        preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $events);

        $ranges = [];
        $limit = now()->addYears(2)->toDateString();
        $today = now()->toDateString();

        foreach (array_slice($events[1], 0, self::MAX_EVENTS) as $event) {
            if (preg_match('/^STATUS:CANCELLED/m', $event) || ! preg_match('/^DTSTART([^:\n]*):(\d{8})(T\d{6}Z?)?/m', $event, $start)) {
                continue;
            }

            $from = Carbon::createFromFormat('Ymd', $start[2]);
            $allDay = str_contains($start[1], 'VALUE=DATE') && empty($start[3]);

            if (preg_match('/^DTEND[^:\n]*:(\d{8})(T\d{6}Z?)?/m', $event, $end)) {
                $to = Carbon::createFromFormat('Ymd', $end[1]);
                // An all-day end date is exclusive (the day after the last night); a timed end falls on the last day itself.
                if ($allDay || empty($end[2])) {
                    $to->subDay();
                }
            } else {
                $to = $from->copy();
            }

            if ($to->lt($from)) {
                $to = $from->copy();
            }

            if ($to->toDateString() >= $today && $from->toDateString() <= $limit) {
                $ranges[] = [$from->toDateString(), $to->toDateString()];
            }
        }

        return $ranges;
    }
}
