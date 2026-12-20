<?php

namespace App\Actions\Mail;

use App\Models\MailMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Files sent through a private page arrive in Admin, Mail like an email with attachments. Stored privately, only ever downloaded. */
class ReceiveUpload
{
    /** @param array<int, UploadedFile> $files */
    public function __invoke(array $files, string $email, string $name, ?int $hostId = null): void
    {
        $stored = array_map(fn (UploadedFile $file) => ['path' => $file->store('mail-attachments/in', 'local'), 'name' => Str::limit(basename($file->getClientOriginalName()), 120, '')], $files);

        MailMessage::create(['host_id' => $hostId, 'direction' => 'in', 'email' => Str::lower($email), 'name' => Str::limit($name, 158, ''), 'subject' => 'Files uploaded by '.Str::limit($name, 100, ''),
            'body' => count($stored).' file(s) sent through their private page.', 'attachments' => $stored, 'sent_at' => now()]);
    }

    public const RULES = ['files' => ['required', 'array', 'max:5'], 'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']];
}
