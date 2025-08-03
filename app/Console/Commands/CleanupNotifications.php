<?php

namespace App\Console\Commands;

use App\Jobs\CleanupOldNotifications;
use Illuminate\Console\Command;

class CleanupNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:cleanup {--days=30 : Number of days old to cleanup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old notifications from the database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        
        $this->info("Cleaning up notifications older than {$days} days...");
        
        CleanupOldNotifications::dispatch($days);
        
        $this->info('Cleanup job dispatched successfully.');
        
        return self::SUCCESS;
    }
} 