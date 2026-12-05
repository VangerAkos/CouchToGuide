<?php

namespace App\Console\Commands;

use App\Services\PayoutReleaser;
use Illuminate\Console\Command;

class ReleasePayouts extends Command
{
    protected $signature = 'payouts:release';

    protected $description = 'Move earnings into guide balances once the 24-hour hold after a tour has ended';

    public function handle(PayoutReleaser $releaser): int
    {
        $result = $releaser->release();

        $this->info(sprintf(
            '%d booking(s) cleared for %d guide(s), %.2f added to balances.',
            $result['bookings'], $result['guides'], $result['amount']
        ));

        return self::SUCCESS;
    }
}
