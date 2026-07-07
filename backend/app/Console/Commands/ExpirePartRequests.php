<?php

namespace App\Console\Commands;

use App\Enums\PartRequestStatus;
use App\Models\PartRequest;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/**
 * Sweeps open part requests whose window has elapsed, marks them expired, and
 * notifies the requesting customers (FR-7.5). Scheduled hourly in
 * routes/console.php.
 */
class ExpirePartRequests extends Command
{
    protected $signature = 'rabesh:expire-part-requests';

    protected $description = 'Expire open part requests past their expires_at and notify customers (FR-7.5)';

    public function handle(NotificationService $notifications): int
    {
        $now = now();
        $expiredCount = 0;

        PartRequest::query()
            ->where('status', PartRequestStatus::Open->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->with('customer')
            ->chunkById(200, function ($requests) use ($notifications, &$expiredCount) {
                foreach ($requests as $request) {
                    $request->status = PartRequestStatus::Expired;
                    $request->save();
                    $expiredCount++;

                    if ($request->customer !== null) {
                        $notifications->notifyUser($request->customer, 'part_request_expired', [
                            'title' => __('messages.notifications.part_request_expired.title'),
                            'body' => __('messages.notifications.part_request_expired.body', [
                                'part' => $request->part_name,
                            ]),
                            'data' => [
                                'part_request_id' => $request->id,
                                'part_name' => $request->part_name,
                            ],
                        ]);
                    }
                }
            });

        $this->info("Expired {$expiredCount} part request(s).");

        return self::SUCCESS;
    }
}
