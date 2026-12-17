<?php

namespace App\Console\Commands;

use App\Models\Faq;
use App\Models\Island;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:purge')]
#[Description('Delete all demo islands, hosts, users, FAQs and testimonials')]
class DemoPurge extends Command
{
    public function handle(): int
    {
        Island::where('is_demo', true)->get()->each->delete();
        Faq::where('is_demo', true)->delete();
        Testimonial::where('is_demo', true)->delete();
        User::where('email', 'like', 'demo-%@example.test')->delete();

        $this->info('Demo data removed.');

        return self::SUCCESS;
    }
}
