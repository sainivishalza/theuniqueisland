<?php

namespace App\Actions\Mail;

use App\Models\Conversation;
use App\Models\Host;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Support\Str;

/** Adds brokers from a CSV with a header row: name, email, company, language. Existing addresses are left alone. */
class ImportBrokers
{
    /** @return array{0: int, 1: int} added, skipped */
    public function __invoke(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = array_map(fn ($h) => Str::lower(trim((string) $h, " \t\xEF\xBB\xBF")), fgetcsv($handle, null, ',', '"', '') ?: []);
        $added = $skipped = 0;
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false && $added < 500) {
            $row = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')) ?: [];
            $email = Str::lower(trim($row['email'] ?? ''));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160 || User::whereRaw('lower(email) = ?', [$email])->exists()) {
                $skipped++;

                continue;
            }
            $company = Str::limit(trim($row['company'] ?? ''), 160, '');
            $name = Str::limit(trim($row['name'] ?? '') ?: ($company ?: Str::before($email, '@')), 120, '');
            $language = in_array($row['language'] ?? '', config('app.supported_locales'), true) ? $row['language'] : 'en';
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Str::password(32)]);
            $host = Host::create(['user_id' => $user->id, 'display_name' => $company ?: $name, 'company' => $company, 'status' => 'approved', 'is_broker' => true, 'language' => $language]);
            MailMessage::whereNull('host_id')->where('email', $email)->update(['host_id' => $host->id]);
            Conversation::syncEmail($email);
            $added++;
        }
        fclose($handle);

        return [$added, $skipped];
    }
}
