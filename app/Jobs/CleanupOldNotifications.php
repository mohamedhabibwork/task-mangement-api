<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupOldNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $daysOld = 30
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $cutoffDate = now()->subDays($this->daysOld);
            
            $deletedCount = DB::table('notifications')
                ->where('created_at', '<', $cutoffDate)
                ->delete();

            Log::info("Cleaned up old notifications", [
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate->toDateTimeString(),
                'days_old' => $this->daysOld,
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to cleanup old notifications: " . $e->getMessage(), [
                'error' => $e->getMessage(),
                'days_old' => $this->daysOld,
            ]);
            
            throw $e;
        }
    }
} 