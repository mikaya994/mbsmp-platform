<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check';

    protected $description = 'Expire due business subscriptions and notify businesses approaching expiry';

    public function handle()
    {
        $result = SubscriptionService::expireDue();
        $this->info('Expired: ' . $result['expired'] . ', expiring soon notified: ' . $result['expiring_soon']);

        return self::SUCCESS;
    }
}
