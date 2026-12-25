<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/** What one email address wants to hear from us. An address with no row gets the defaults: everything it asked for, nothing else. */
class EmailPreference extends Model
{
    public const KINDS = ['island_alerts' => 'New islands and price drops', 'deal_updates' => 'Updates on my purchase', 'surveys' => 'A short question after an enquiry', 'reminders' => 'A reminder when I leave a message unsent'];

    protected $fillable = ['email', 'island_alerts', 'deal_updates', 'surveys', 'reminders', 'unsubscribed_all_at'];

    protected function casts(): array
    {
        return ['island_alerts' => 'boolean', 'deal_updates' => 'boolean', 'surveys' => 'boolean', 'reminders' => 'boolean', 'unsubscribed_all_at' => 'datetime'];
    }

    public static function allows(?string $email, string $kind): bool
    {
        if (! $email || ! array_key_exists($kind, self::KINDS)) {
            return false;
        }
        $row = self::where('email', mb_strtolower(trim($email)))->first();

        return ! $row || (! $row->unsubscribed_all_at && $row->{$kind});
    }

    /** A private link, valid for a year, where this address can change what it receives. */
    public static function link(string $email): string
    {
        return URL::temporarySignedRoute('email.preferences', now()->addYear(), ['email' => mb_strtolower(trim($email))]);
    }
}
