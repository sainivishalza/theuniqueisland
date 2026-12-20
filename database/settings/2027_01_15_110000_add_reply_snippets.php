<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.reply_snippets', [
            ['name' => 'Still available', 'text' => 'Yes, this island is still available at the listed price.'],
            ['name' => 'Ask budget and timing', 'text' => 'Could you tell me your budget, when you plan to buy and which country you would buy from?'],
            ['name' => 'Offer a call', 'text' => 'I would be happy to talk it through. Which day and time suit you for a short call?'],
            ['name' => 'Foreign buyer note', 'text' => 'Rules for foreign buyers differ by country. Please ask an independent local lawyer to check the title and your right to own before paying anything.'],
            ['name' => 'No deposit warning', 'text' => 'Please never pay a deposit before the title has been checked.'],
        ]);
    }
};
