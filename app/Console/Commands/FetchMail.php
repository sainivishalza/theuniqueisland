<?php

namespace App\Console\Commands;

use App\Actions\Mail\BrokerMail;
use App\Models\MailMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\ClientManager;

/** Copies recent mail from the site's inbox into the admin. The mailbox is only read: nothing is moved, deleted or marked as read. */
class FetchMail extends Command
{
    protected $signature = 'mail:fetch {--days=14}';

    protected $description = 'Fetch recent email from the site mailbox into the admin inbox';

    public function handle(BrokerMail $mail): int
    {
        $password = config('mail.mailers.smtp.password');
        if (! $password) {
            $this->warn('No mailbox password is set.');

            return self::SUCCESS;
        }

        $client = (new ClientManager)->make([
            'host' => config('services.imap.host'), 'port' => config('services.imap.port'), 'encryption' => 'ssl', 'validate_cert' => true,
            'username' => config('mail.mailers.smtp.username'), 'password' => $password, 'protocol' => 'imap',
        ]);
        $client->connect();

        $new = 0;
        $messages = $client->getFolder('INBOX')->query()->since(now()->subDays((int) $this->option('days')))->leaveUnread()->setFetchOrder('desc')->limit(100)->get();
        foreach ($messages as $message) {
            $from = $message->getFrom()[0] ?? null;
            if (! $from?->mail) {
                continue;
            }
            $body = $message->hasTextBody() ? $message->getTextBody() : html_entity_decode(strip_tags(preg_replace('#<(style|script)\b.*?</\1>#is', '', (string) $message->getHTMLBody())));
            $id = Str::limit((string) $message->getMessageId() ?: sha1($from->mail.$message->getSubject().$message->getDate()), 190, '');
            if (MailMessage::where('message_id', $id)->exists()) {
                continue;
            }
            // Kept on the private disk under a random name: only downloaded, never shown as a page.
            $files = [];
            foreach ($message->getAttachments() as $attachment) {
                if (count($files) < 10 && (int) $attachment->getSize() <= 10 * 1024 * 1024) {
                    $path = 'mail-attachments/in/'.Str::random(40);
                    Storage::disk('local')->put($path, (string) $attachment->getContent());
                    $files[] = ['path' => $path, 'name' => Str::limit(basename((string) $attachment->getName()) ?: 'file', 120, '')];
                }
            }
            $new += $mail->receive($id, $from->mail, (string) $from->personal, (string) $message->getSubject(), trim((string) $body), Carbon::parse((string) $message->getDate()), $files) ? 1 : 0;
        }
        $client->disconnect();
        $this->info("{$new} new message(s).");

        return self::SUCCESS;
    }
}
