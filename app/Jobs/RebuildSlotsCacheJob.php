<?php

namespace App\Jobs;

use App\SlotsCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RebuildSlotsCacheJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(SlotsCache $cache): void
    {
        $cache->rebuildCache();
    }
}
