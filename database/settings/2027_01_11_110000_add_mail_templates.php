<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.mail_templates', [
            ['name' => '1. First contact: your islands on our site', 'subject' => 'Your island listings on The Unique Island', 'with_islands' => true, 'body' => 'Hello {name},

I run The Unique Island, a marketplace for buying and renting private islands. We have added listings for islands that {company} offers, with the facts written in our own words.

We would like to work with you and send you the buyer enquiries for these islands. There is nothing to pay to reply.

Could you tell us:
1. May we keep these listings and photos on our site?
2. Are the islands still available, and are the prices current?
3. Who should receive the buyer enquiries?

If you do not want a listing there, reply and we will remove it within 48 hours.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '2. Follow up: no reply yet', 'subject' => 'Following up: your island listings', 'with_islands' => true, 'body' => 'Hello {name},

I wrote a few days ago about your island listings on The Unique Island and want to make sure it reached you.

Please reply with yes to keep them, or no and we will remove them. If someone else at {company} handles this, I would be grateful for their email.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '3. Written permission to list', 'subject' => 'Please confirm permission to list your islands', 'with_islands' => true, 'body' => 'Hello {name},

Thank you for your interest. So that we both have it in writing, please reply with the sentence below:

"I confirm that {company} allows The Unique Island to publish the listings and photos for the islands below, that we have the right to share those photos, and that we can end this permission by email at any time."

Please add your name and position under it.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '4. Commission agreement', 'subject' => 'Commission terms for buyer introductions', 'with_islands' => false, 'body' => 'Hello {name},

Before we introduce buyers, here are the terms we propose:

- Sale: [percentage] % of the sale price, paid to us within [number] days of completion.
- Rental: [percentage] % of each booking we introduce.
- A buyer we introduce stays ours for [number] months.
- No fee if there is no sale or booking.

Please reply to agree, or tell us what you would change. A signed agreement will follow.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '5. Ask for photos, 360 and drone video', 'subject' => 'Better photos for your island listings', 'with_islands' => true, 'body' => 'Hello {name},

Listings with good pictures get more serious enquiries. If you have them, please send:

- High resolution photos (at least 1920 px wide)
- 360 degree photos
- A drone video or a video link
- A map or site plan

Please send only pictures you own or may share.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '6. Check the listing details', 'subject' => 'Please check your listing details', 'with_islands' => true, 'body' => 'Hello {name},

Please check the islands below and correct anything that is wrong:

- Price and currency
- Size
- Title: freehold, leasehold or concession, and what a foreign buyer would get
- Availability
- Buildings, water, power and access

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '7. Documents for verification', 'subject' => 'Documents to verify your listing', 'with_islands' => false, 'body' => 'Hello {name},

We show buyers which facts have been checked. To check yours, please send:

- Proof of title or lease
- A survey or boundary plan
- Proof that you are authorised to sell or rent the island
- Any permits that apply

We keep these documents private and share them only with your agreement.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '8. New buyer enquiry', 'subject' => 'A buyer is interested in [island name]', 'with_islands' => false, 'body' => 'Hello {name},

A buyer has asked about [island name].

Their question: [question]
Budget: [budget]
Timeframe: [timeframe]

Please tell us whether it is still available and the price today. We will pass on your answer and introduce the buyer under our agreed terms.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '9. Your listing is live', 'subject' => 'Your listing is live', 'with_islands' => true, 'body' => 'Hello {name},

Thank you. Your listings are now live, with the links below. Please tell us at once if the price or availability changes, or if an island is sold.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
            ['name' => '10. Listing removed', 'subject' => 'Your listing has been removed', 'with_islands' => false, 'body' => 'Hello {name},

As you asked, we have removed your listings from The Unique Island. If you would like to list again, just reply to this email.

Kind regards
{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com'],
        ]);
    }
};
