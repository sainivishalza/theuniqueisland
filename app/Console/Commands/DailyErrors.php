<?php

namespace App\Console\Commands;

use App\Settings\SiteSettings;
use App\Support\ErrorLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class DailyErrors extends Command
{
    protected $signature = 'errors:daily';

    protected $description = 'Email yesterday\'s errors, if there were any';

    public function handle(SiteSettings $site): int
    {
        $errors = ErrorLog::take();
        $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();
        if (($errors || $failed) && $site->contact_email) {
            arsort($errors);
            $lines = collect($errors)->map(fn (int $times, string $what) => "- {$times}x {$what}")->implode("\n");
            Mail::raw("Errors on the site in the last day:\n\n".($lines ?: 'none')."\n\nBackground jobs that failed: {$failed}", fn ($m) => $m->to($site->contact_email)->subject('Site errors: '.(array_sum($errors) + $failed)));
        }

        return self::SUCCESS;
    }
}
