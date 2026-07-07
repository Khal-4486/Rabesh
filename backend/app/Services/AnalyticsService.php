<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PartRequestStatus;
use App\Enums\PartStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;

/**
 * Administrator dashboard analytics (UC-16/17, FR-17.4). Aggregates counts
 * across the platform for the /admin/analytics endpoint and Blade dashboard.
 */
class AnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function platformStats(): array
    {
        return [
            'users' => $this->userStats(),
            'parts' => $this->partStats(),
            'orders' => $this->orderStats(),
            'revenue' => $this->revenue(),
            'open_disputes' => $this->openDisputes(),
            'pending_approvals' => $this->pendingApprovals(),
            'part_requests' => $this->partRequestStats(),
        ];
    }

    /**
     * Users broken down by role and by status.
     *
     * @return array<string, mixed>
     */
    public function userStats(): array
    {
        $byRole = User::query()
            ->selectRaw('role, COUNT(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role')
            ->all();

        $byStatus = User::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'total' => (int) array_sum($byRole),
            'by_role' => $this->fillKeys(Role::cases(), $byRole),
            'by_status' => $this->fillKeys(UserStatus::cases(), $byStatus),
        ];
    }

    /**
     * Parts grouped by listing status.
     *
     * @return array<string, mixed>
     */
    public function partStats(): array
    {
        $byStatus = Part::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'total' => (int) array_sum($byStatus),
            'by_status' => $this->fillKeys(PartStatus::cases(), $byStatus),
        ];
    }

    /**
     * Orders grouped by status.
     *
     * @return array<string, mixed>
     */
    public function orderStats(): array
    {
        $byStatus = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'total' => (int) array_sum($byStatus),
            'by_status' => $this->fillKeys(OrderStatus::cases(), $byStatus),
        ];
    }

    /**
     * Part requests grouped by status.
     *
     * @return array<string, mixed>
     */
    public function partRequestStats(): array
    {
        $byStatus = PartRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return [
            'total' => (int) array_sum($byStatus),
            'by_status' => $this->fillKeys(PartRequestStatus::cases(), $byStatus),
        ];
    }

    /**
     * Gross revenue = sum of totals for completed orders (COD marketplace).
     */
    public function revenue(): string
    {
        $sum = Order::query()
            ->where('status', OrderStatus::Completed->value)
            ->sum('total');

        return number_format((float) $sum, 2, '.', '');
    }

    /**
     * Disputes still awaiting an admin decision.
     */
    public function openDisputes(): int
    {
        return ReturnRequest::query()
            ->where('status', ReturnStatus::UnderReview->value)
            ->count();
    }

    /**
     * Work queued for admins: pending accounts, listings, and reviews.
     *
     * @return array<string, int>
     */
    public function pendingApprovals(): array
    {
        return [
            'accounts' => User::query()
                ->where('status', UserStatus::Pending->value)
                ->count(),
            'parts' => Part::query()
                ->where('status', PartStatus::Pending->value)
                ->count(),
            'reviews' => Review::query()
                ->where('status', ReviewStatus::Pending->value)
                ->count(),
            'disputes' => $this->openDisputes(),
        ];
    }

    /**
     * Ensure every enum case appears (zero-filled) in a grouped count map.
     *
     * @param  array<int, \BackedEnum>  $cases
     * @param  array<string, int|string>  $counts
     * @return array<string, int>
     */
    protected function fillKeys(array $cases, array $counts): array
    {
        $result = [];
        foreach ($cases as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }

        return $result;
    }
}
