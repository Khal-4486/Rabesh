<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\PartStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPartRequest;
use App\Http\Resources\PartResource;
use App\Http\Resources\ReviewResource;
use App\Models\AuditLog;
use App\Models\MerchantProfile;
use App\Models\Part;
use App\Models\Review;
use App\Notifications\ListingModeratedNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Content moderation API (UC-16 / FR-16.3/16.4) plus review moderation
 * (FR-11.3). Listing decisions notify the owning merchant via
 * ListingModeratedNotification; approving a review recomputes the merchant's
 * cached rating aggregate. Every decision is audit-logged (SRS §2.14.3).
 */
class ModerationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Pending listings queue awaiting moderation (FR-16.3), oldest first.
     */
    public function pendingParts(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $parts = Part::query()
            ->pending()
            ->with(['merchant.merchantProfile', 'category', 'images'])
            ->oldest()
            ->paginate($perPage)
            ->withQueryString();

        return PartResource::collection($parts)->response();
    }

    /**
     * Approve a pending listing → active, published, merchant notified (FR-16.3).
     */
    public function approvePart(Request $request, Part $part): JsonResponse
    {
        if ($part->status !== PartStatus::Pending) {
            return response()->json([
                'data' => new PartResource($this->loadPart($part)),
                'message' => __('This listing is not pending review.'),
            ]);
        }

        $part->status = PartStatus::Active;
        $part->approved_at = now();
        $part->rejected_reason = null;
        $part->save();

        AuditLog::record($request->user()->id, 'listing.approved', $part, [], $request->ip());

        $part->loadMissing('merchant');
        if ($part->merchant) {
            $this->notifications->send($part->merchant, new ListingModeratedNotification($part));
        }

        return response()->json([
            'data' => new PartResource($this->loadPart($part)),
            'message' => __('Listing ":title" approved.', ['title' => $part->title]),
        ]);
    }

    /**
     * Reject a pending listing with a required reason, merchant notified (FR-16.4).
     */
    public function rejectPart(RejectPartRequest $request, Part $part): JsonResponse
    {
        if ($part->status !== PartStatus::Pending) {
            return response()->json([
                'data' => new PartResource($this->loadPart($part)),
                'message' => __('This listing is not pending review.'),
            ]);
        }

        $reason = (string) $request->validated('reason');

        $part->status = PartStatus::Rejected;
        $part->rejected_reason = $reason;
        $part->approved_at = null;
        $part->save();

        AuditLog::record($request->user()->id, 'listing.rejected', $part, ['reason' => $reason], $request->ip());

        $part->loadMissing('merchant');
        if ($part->merchant) {
            $this->notifications->send($part->merchant, new ListingModeratedNotification($part));
        }

        return response()->json([
            'data' => new PartResource($this->loadPart($part)),
            'message' => __('Listing ":title" rejected.', ['title' => $part->title]),
        ]);
    }

    /**
     * Pending reviews queue awaiting moderation (FR-11.3), oldest first.
     */
    public function pendingReviews(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $reviews = Review::query()
            ->where('status', ReviewStatus::Pending->value)
            ->with(['customer', 'merchant.merchantProfile'])
            ->oldest()
            ->paginate($perPage)
            ->withQueryString();

        return ReviewResource::collection($reviews)->response();
    }

    /**
     * Approve a pending review and refresh the merchant's rating aggregate
     * (FR-11.3): recomputes merchant_profiles.avg_rating + ratings_count.
     */
    public function approveReview(Request $request, Review $review): JsonResponse
    {
        if ($review->status !== ReviewStatus::Pending) {
            return response()->json([
                'data' => new ReviewResource($review->load(['customer', 'merchant.merchantProfile'])),
                'message' => __('This review has already been moderated.'),
            ]);
        }

        DB::transaction(function () use ($review) {
            $review->status = ReviewStatus::Approved;
            $review->save();

            $this->recalculateMerchantRating($review->merchant_id);
        });

        AuditLog::record($request->user()->id, 'review.approved', $review, [], $request->ip());

        return response()->json([
            'data' => new ReviewResource($review->load(['customer', 'merchant.merchantProfile'])),
            'message' => __('Review approved and published.'),
        ]);
    }

    /**
     * Reject a pending review (FR-11.3). No rating recomputation needed.
     */
    public function rejectReview(Request $request, Review $review): JsonResponse
    {
        if ($review->status !== ReviewStatus::Pending) {
            return response()->json([
                'data' => new ReviewResource($review->load(['customer', 'merchant.merchantProfile'])),
                'message' => __('This review has already been moderated.'),
            ]);
        }

        $review->status = ReviewStatus::Rejected;
        $review->save();

        AuditLog::record($request->user()->id, 'review.rejected', $review, [], $request->ip());

        return response()->json([
            'data' => new ReviewResource($review->load(['customer', 'merchant.merchantProfile'])),
            'message' => __('Review rejected.'),
        ]);
    }

    /**
     * Eager-load the relations PartResource renders for a moderation response.
     */
    private function loadPart(Part $part): Part
    {
        return $part->load(['merchant.merchantProfile', 'category', 'images']);
    }

    /**
     * Recompute the merchant's cached rating aggregate from approved reviews.
     */
    private function recalculateMerchantRating(int $merchantId): void
    {
        $agg = Review::query()
            ->where('merchant_id', $merchantId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as c, AVG(rating) as a')
            ->first();

        $profile = MerchantProfile::where('user_id', $merchantId)->first();
        if ($profile) {
            $profile->ratings_count = (int) ($agg->c ?? 0);
            $profile->avg_rating = round((float) ($agg->a ?? 0), 2);
            $profile->save();
        }
    }
}
