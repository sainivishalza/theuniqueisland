<?php

namespace App\Support\Agent;

/** Messages that need no AI: ones with no words of the sender's own, and a bare hello. */
class ShortMessage
{
    public const GREETING_REPLY = "Hello, thank you for writing to The Unique Island. Which country are you interested in, would you like to buy or rent, and what budget do you have in mind?\n\nThe Unique Island team";

    /** Only a reel, photo, file, sticker or emoji: nothing to answer until a person has looked. */
    public static function textless(string $text): bool
    {
        $own = preg_replace(['/^\[[^\]]*\]$/mu', '/^(Reel|Shared|Photo|Video|File): https:\/\/\S+$/mu'], '', trim($text));

        return ! preg_match('/[\p{L}\p{N}]/u', (string) $own);
    }

    public static function greeting(string $text): bool
    {
        return (bool) preg_match('/^\W*(hi+|hello+|hey+|good (morning|afternoon|evening|day))( there| sir| team)?[^\p{L}\p{N}]*$/iu', trim($text));
    }
}
