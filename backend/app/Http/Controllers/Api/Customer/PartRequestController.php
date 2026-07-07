<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\PartStatus;
use App\Enums\PartRequestStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AcceptBidRequest;
use App\Http\Requests\Customer\StorePartRequestRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PartRequestResource;
use App\Models\Bid;
use App\Models\PartRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\BidService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reverse-auction part requests, customer side (UC-07, FR-7.*). A customer
 * posts a request describing a part they need; matching merchants are notified
 * and may bid, and the customer accepts a winning bid to create an order.
 */
class PartRequestController extends Controller
{
    public function __construct(
        private readonly BidService $bids,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * POST /part-requests — post a request (FR-7.1). The expiry is derived from
     * the part_request_expiry_hours platform setting; matching merchants are
     * notified so they can bid.
     */
    public function store(StorePartRequestRequest $request): JsonResponse
    {
        $data = $request->validated();

        $expiryHours = (int) Setting::get('part_request_expiry_hours', 72);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('part_requests', 'public');
        }

        /** @var PartRequest $partRequest */
        $partRequest = DB::transaction(function () use ($request, $data, $expiryHours, $photoPath) {
            return $request->user()->partRequests()->create([
                'category_id' => $data['category_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'vin' => $data['vin'] ?? null,
                'part_name' => $data['part_name'],
                'description' => $data['description'] ?? null,
                'photo_path' => $photoPath,
                'status' => PartRequestStatus::Open,
                'expires_at' => now()->addHours($expiryHours),
            ]);
        });

        $this->notifyMatchingMerchants($partRequest);

        $partRequest->load(['category', 'vehicle.make', 'vehicle.model']);

        return response()->json([
            'data' => new PartRequestResource($partRequest),
        ], 201);
    }

    /**
     * GET /part-requests — the customer's own requests with bid counts (FR-7.3).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $requests = $request->user()
            ->partRequests()
            ->with(['category', 'vehicle.make', 'vehicle.model'])
            ->withCount('bids')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return PartRequestResource::collection($requests)->response();
    }

    /**
     * GET /part-requests/{part_request} — one request with the bids it received
     * (FR-7.3). Ownership enforced.
     */
    public function show(Request $request, PartRequest $partRequest): JsonResponse
    {
        $this->authorizeOwnership($request, $partRequest);

        $partRequest->load([
            'category',
            'vehicle.make',
            'vehicle.model',
            'bids' => fn ($q) => $q->latest(),
            'bids.merchant.merchantProfile',
        ]);

        return response()->json([
            'data' => new PartRequestResource($partRequest),
        ]);
    }

    /**
     * POST /part-requests/{part_request}/bids/{bid}/accept — accept a bid,
     * creating an order via BidService (FR-7.4). Ownership of the request is
     * enforced by the FormRequest; that the bid belongs to this request and is
     * still open is validated here + inside BidService.
     */
    public function acceptBid(AcceptBidRequest $request, PartRequest $partRequest, Bid $bid): JsonResponse
    {
        abort_unless($bid->part_request_id === $partRequest->id, 404);

        $order = $this->bids->accept($bid);

        $order->load(['items', 'merchant.merchantProfile', 'statusHistory']);

        return response()->json([
            'data' => new OrderResource($order),
        ], 201);
    }

    /**
     * Notify active merchants who can plausibly fulfil the request (FR-7.1):
     * those with active listings in the requested category, or — when no
     * category is given — every active merchant. Best-effort, in-app + FCM.
     */
    private function notifyMatchingMerchants(PartRequest $partRequest): void
    {
        $query = User::query()
            ->where('role', Role::Merchant->value)
            ->where('status', UserStatus::Active->value);

        if ($partRequest->category_id !== null) {
            $query->whereHas('parts', function ($q) use ($partRequest): void {
                $q->where('category_id', $partRequest->category_id)
                    ->where('status', PartStatus::Active->value);
            });
        }

        $query->chunkById(200, function ($merchants) use ($partRequest): void {
            foreach ($merchants as $merchant) {
                $this->notifications->notifyUser($merchant, 'new_part_request', [
                    'title' => __('messages.part_requests.notify_title'),
                    'body' => __('messages.part_requests.notify_body', ['part' => $partRequest->part_name]),
                    'data' => [
                        'part_request_id' => $partRequest->id,
                        'category_id' => $partRequest->category_id,
                    ],
                ]);
            }
        });
    }

    /**
     * Guard that the authenticated customer owns the part request (404).
     */
    private function authorizeOwnership(Request $request, PartRequest $partRequest): void
    {
        abort_unless($partRequest->customer_id === $request->user()->id, 404);
    }
}
