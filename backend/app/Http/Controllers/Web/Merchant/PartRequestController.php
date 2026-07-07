<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\BidStatus;
use App\Enums\PartCondition;
use App\Enums\PartRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\PartRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Reverse-auction: open customer part requests + merchant bidding
 * (UC-13 / FR-13.*).
 */
class PartRequestController extends Controller
{
    public function index(Request $request): View
    {
        $merchantId = $request->user()->id;

        $query = PartRequest::query()
            ->where('status', PartRequestStatus::Open->value)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['customer', 'category', 'vehicle.make', 'vehicle.model'])
            ->withCount('bids');

        if ($term = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($term) {
                $q->where('part_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $requests = $query->latest()->paginate(10)->withQueryString();

        // Track which requests this merchant already bid on (one bid per request).
        $myBids = Bid::where('merchant_id', $merchantId)
            ->whereIn('part_request_id', $requests->pluck('id'))
            ->get()
            ->keyBy('part_request_id');

        return view('merchant.requests.index', compact('requests', 'myBids'));
    }

    public function show(Request $request, PartRequest $partRequest): View
    {
        $partRequest->load(['customer', 'category', 'vehicle.make', 'vehicle.model']);

        $myBid = Bid::where('merchant_id', $request->user()->id)
            ->where('part_request_id', $partRequest->id)
            ->first();

        $conditions = PartCondition::cases();

        return view('merchant.requests.show', compact('partRequest', 'myBid', 'conditions'));
    }

    /** FR-13.2 — submit a bid on an open request (one per merchant per request). */
    public function bid(Request $request, PartRequest $partRequest): RedirectResponse
    {
        if (! $partRequest->status->acceptsBids() || $partRequest->isExpired()) {
            return back()->with('error', __('This request is no longer accepting bids.'));
        }

        $exists = Bid::where('merchant_id', $request->user()->id)
            ->where('part_request_id', $partRequest->id)
            ->exists();

        if ($exists) {
            return back()->with('error', __('You have already submitted a bid for this request.'));
        }

        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'condition' => ['required', Rule::in(PartCondition::values())],
            'availability' => ['required', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $partRequest, $data) {
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store("bids/{$partRequest->id}", 'public');
            }

            Bid::create([
                'part_request_id' => $partRequest->id,
                'merchant_id' => $request->user()->id,
                'price' => $data['price'],
                'condition' => $data['condition'],
                'availability' => $data['availability'],
                'photo_path' => $photoPath,
                'status' => BidStatus::Submitted,
            ]);
        });

        return redirect()
            ->route('merchant.requests.show', $partRequest)
            ->with('success', __('Your bid has been submitted.'));
    }
}
