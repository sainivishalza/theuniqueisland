<?php

namespace App\Console\Commands;

use App\Support\ExchangeRates;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rates:update')]
#[Description('Refresh the currency conversion table from the daily rate feed')]
class UpdateExchangeRates extends Command
{
    public function handle(ExchangeRates $rates): int
    {
        $result = $rates->refresh();
        $result['ok'] ? $this->info($result['message']) : $this->error($result['message']);

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
