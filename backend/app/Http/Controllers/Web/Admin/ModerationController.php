<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\PartStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Part;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Content moderation — pending listings (FR-16.3/16.4) and pending reviews
 * (FR-11.3). Each decision is audit-logged.
 */
class ModerationController extends Controller
{
    /** Pending listings queue. */
    public function listings(Request $request): View
    {
        $parts = Part::where('status', PartStatus::Pending->value)
            ->with(['merchant', 'category', 'primaryImage'])
            ->oldest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.moderation.listings', compact('parts'));
    }

    public function showListing(Part $part): View
    {
        $part->load(['merchant', 'category', 'images', 'compatibleVehicles.make', 'compatibleVehicles.model']);

        return view('admin.moderation.listing_show', compact('part'));
    }

    public function approveListing(Request $request, Part $part): RedirectResponse
    {
        if ($part->status !== PartStatus::Pending) {
            return back()->with('info', __('This listing is not pending review.'));
        }

        $part->status = PartStatus::Active;
        $part->approved_at = now();
        $part->rejected_reason = null;
        $part->save();

        AuditLog::record($request->user()->id, 'listing.approved', $part, [], $request->ip());

        return back()->with('success', __('Listing ":title" approved.', ['title' => $part->title]));
    }

    public function rejectListing(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($part->status !== PartStatus::Pending) {
            return back()->with('info', __('This listing is not pending review.'));
        }

        $part->status = PartStatus::Rejected;
        $part->rejected_reason = $data['reason'];
        $part->approved_at = null;
        $part->save();

        AuditLog::record(
            $request->user()->id,
            'listing.rejected',
            $part,
            ['reason' => $data['reason']],
            $request->ip(),
        );

        return back()->with('success', __('Listing ":title" rejected.', ['title' => $part->title]));
    }

    /** Pending reviews queue (FR-11.3). */
    public function reviews(Request $request): View
    {
        $reviews = Review::where('status', ReviewStatus::Pending->value)
            ->with(['customer', 'merchant', 'order'])
            ->oldest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.moderation.reviews', compact('reviews'));
    }

    public function approveReview(Request $request, Review $review): RedirectResponse
    {
        if ($review->status !== ReviewStatus::Pending) {
            return back()->with('info', __('This review has already been moderated.'));
        }

        DB::transaction(function () use ($review) {
            $review->status = ReviewStatus::Approved;
            $review->save();

            $this->recalculateMerchantRating($review->merchant_id);
        });

        AuditLog::record($request->user()->id, 'review.approved', $review, [], $request->ip());

        return back()->with('success', __('Review approved and published.'));
    }

    public function rejectReview(Request $request, Review $review): RedirectResponse
    {
        if ($review->status !== ReviewStatus::Pending) {
            return back()->with('info', __('This review has already been moderated.'));
        }

        $review->status = ReviewStatus::Rejected;
        $review->save();

        AuditLog::record($request->user()->id, 'review.rejected', $review, [], $request->ip());

        return back()->with('success', __('Review rejected.'));
    }

    /** Refresh the merchant's cached rating aggregate from approved reviews. */
    private function recalculateMerchantRating(int $merchantId): void
    {
        $agg = Review::where('merchant_id', $merchantId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as c, AVG(rating) as a')
            ->first();

        $profile = \App\Models\MerchantProfile::where('user_id', $merchantId)->first();
        if ($profile) {
            $profile->ratings_count = (int) ($agg->c ?? 0);
            $profile->avg_rating = round((float) ($agg->a ?? 0), 2);
            $profile->save();
        }
    }
}
