<?php

namespace App\Console\Commands;

use App\Domains\Crewing\Services\CertificateLifecycleService;
use Illuminate\Console\Command;

class CheckExpiringCertificatesCommand extends Command
{
    protected $signature = 'oceango:check-expiring-certs';

    protected $description = 'Scan active seafarer STCW certificates and update expiry statuses (90/30/7d)';

    public function handle(CertificateLifecycleService $lifecycle): int
    {
        $summary = $lifecycle->refreshExpiryStatuses();

        $this->info(sprintf(
            'Checked %d certificates | Expired: %d | <=7d: %d | <=30d: %d | <=90d: %d | Valid: %d',
            $summary['checked'],
            $summary['expired'],
            $summary['critical_7d'],
            $summary['warning_30d'],
            $summary['notice_90d'],
            $summary['valid'],
        ));

        return self::SUCCESS;
    }
}
