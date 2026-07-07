<?php

namespace Database\Seeders;

use App\Enums\BidStatus;
use App\Enums\OrderStatus;
use App\Enums\PartCondition;
use App\Enums\PartRequestStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Bid;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\DriverLocation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestImage;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Database\Factories\PartFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Transactional demo data (UC-06..UC-18): orders spanning the whole status
 * machine with matching status history, live driver locations, a completed +
 * reviewed order, competing reverse-auction bids, a supervised conversation,
 * and a return under review.
 *
 * Every order writes {@see OrderStatusHistory} rows consistent with its final
 * status, so `/orders/{id}/tracking` (FR-9) renders a believable timeline.
 */
class MarketplaceSeeder extends Seeder
{
    private int $orderSeq = 1;

    public function run(): void
    {
        $customers = $this->users(Role::Customer);
        $drivers = $this->users(Role::Driver);
        $merchants = User::query()
            ->where('role', Role::Merchant->value)
            ->where('email', 'like', 'merchant%@rabesh.ly')
            ->orderBy('id')
            ->get();
        $admin = User::query()->where('role', Role::Admin->value)->first();
        $specialist = User::query()->where('email', 'specialist@rabesh.ly')->first();

        if ($customers->isEmpty() || $merchants->isEmpty() || $drivers->isEmpty()) {
            $this->command?->warn('  MarketplaceSeeder skipped: users missing. Run UserSeeder first.');

            return;
        }

        $deliveryFee = (int) Setting::get('default_delivery_fee', 10);
        $protectionHours = (int) Setting::get('buyer_protection_hours', 72);

        $orderCount = $this->seedOrders($customers, $merchants, $drivers, $admin, $deliveryFee, $protectionHours);
        $requestCount = $this->seedPartRequests($customers, $merchants);
        $this->seedConversations($customers, $merchants, $specialist);
        $this->seedReturnUnderReview($customers, $merchants, $drivers, $admin, $deliveryFee, $protectionHours);
        $this->recomputeMerchantRatings();

        $this->command?->info(sprintf(
            '  Marketplace seeded: %d orders across statuses, %d open part-requests w/ bids, conversations + return.',
            $orderCount,
            $requestCount,
        ));
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    private function users(Role $role): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('role', $role->value)
            ->where('status', UserStatus::Active->value)
            ->orderBy('id')
            ->get();
    }

    /**
     * Build one order per interesting status, each with items, correct totals,
     * a matching status-history trail, and (where relevant) driver locations,
     * buyer-protection window, review and completion.
     *
     * @param \Illuminate\Support\Collection<int, User> $customers
     * @param \Illuminate\Support\Collection<int, User> $merchants
     * @param \Illuminate\Support\Collection<int, User> $drivers
     */
    private function seedOrders(
        \Illuminate\Support\Collection $customers,
        \Illuminate\Support\Collection $merchants,
        \Illuminate\Support\Collection $drivers,
        ?User $admin,
        int $deliveryFee,
        int $protectionHours,
    ): int {
        $count = 0;

        // 1) Pending — awaiting merchant acceptance.
        $this->makeOrder(
            $customers[0], $merchants[0], null, OrderStatus::Pending,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 0,
        );
        $count++;

        // 2) Accepted — merchant accepted, not yet ready.
        $this->makeOrder(
            $customers[1 % $customers->count()], $merchants[1 % $merchants->count()], null, OrderStatus::Accepted,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 1,
        );
        $count++;

        // 3) Ready for pickup — waiting for a driver to claim.
        $this->makeOrder(
            $customers[2 % $customers->count()], $merchants[2 % $merchants->count()], null, OrderStatus::ReadyForPickup,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 1,
        );
        $count++;

        // 4) Out for delivery — driver assigned, live locations recorded.
        $this->makeOrder(
            $customers[3 % $customers->count()], $merchants[3 % $merchants->count()], $drivers[0], OrderStatus::OutForDelivery,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 2, withLocations: true,
        );
        $count++;

        // 5) Delivered — within buyer-protection window (return still possible).
        $this->makeOrder(
            $customers[4 % $customers->count()], $merchants[4 % $merchants->count()], $drivers[1 % $drivers->count()], OrderStatus::Delivered,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 1, withLocations: true, codCollected: true, withinProtection: true,
        );
        $count++;

        // 6) Completed — buyer protection elapsed, approved review attached.
        $this->makeOrder(
            $customers[5 % $customers->count()], $merchants[0], $drivers[2 % $drivers->count()], OrderStatus::Completed,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 10, withLocations: true, codCollected: true, withReview: true,
        );
        $count++;

        // 7) A second completed+reviewed order to give ratings some spread.
        $this->makeOrder(
            $customers[6 % $customers->count()], $merchants[1 % $merchants->count()], $drivers[3 % $drivers->count()], OrderStatus::Completed,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 14, withLocations: true, codCollected: true, withReview: true,
        );
        $count++;

        // 8) Cancelled — customer cancelled while pending.
        $this->makeOrder(
            $customers[7 % $customers->count()], $merchants[2 % $merchants->count()], null, OrderStatus::Cancelled,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 3,
        );
        $count++;

        // 9) Rejected — merchant rejected the order.
        $this->makeOrder(
            $customers[0], $merchants[3 % $merchants->count()], null, OrderStatus::Rejected,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 4,
        );
        $count++;

        return $count;
    }

    /**
     * Create a fully-consistent order in the given terminal/intermediate status.
     */
    private function makeOrder(
        User $customer,
        User $merchant,
        ?User $driver,
        OrderStatus $status,
        int $deliveryFee,
        int $protectionHours,
        ?User $admin,
        int $placedDaysAgo = 0,
        bool $withLocations = false,
        bool $codCollected = false,
        bool $withinProtection = false,
        bool $withReview = false,
    ): Order {
        $placedAt = now()->subDays($placedDaysAgo)->subHours(random_int(1, 8));

        // Pick 1–2 of this merchant's active parts for line items.
        $parts = Part::query()
            ->where('merchant_id', $merchant->id)
            ->where('status', 'active')
            ->inRandomOrder()
            ->limit(random_int(1, 2))
            ->get();

        if ($parts->isEmpty()) {
            $parts = Part::query()->where('merchant_id', $merchant->id)->inRandomOrder()->limit(1)->get();
        }

        $city = $merchant->merchantProfile?->city ?? 'Tripoli';
        $coords = PartFactory::CITY_COORDS[$city] ?? PartFactory::CITY_COORDS['Tripoli'];
        $address = OrderFactory::ADDRESSES[$city][array_rand(OrderFactory::ADDRESSES[$city])] ?? 'City center';

        $subtotal = 0.0;
        /** @var list<array{part: Part, qty: int}> $lines */
        $lines = [];
        foreach ($parts as $part) {
            $qty = random_int(1, 2);
            $subtotal += (float) $part->price * $qty;
            $lines[] = ['part' => $part, 'qty' => $qty];
        }

        $buyerProtectionUntil = null;
        if (in_array($status, [OrderStatus::Delivered, OrderStatus::Completed], true)) {
            // Delivered "now-ish" for within-protection; long ago for completed.
            $deliveredAt = $withinProtection
                ? now()->subHours(random_int(2, max(3, $protectionHours - 6)))
                : now()->subDays(max(1, $placedDaysAgo - 1));
            $buyerProtectionUntil = (clone $deliveredAt)->addHours($protectionHours);
        }

        $order = Order::create([
            'code' => $this->nextCode($placedAt),
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'driver_id' => $driver?->id,
            'status' => $status,
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'delivery_address' => $address,
            'delivery_city' => $city,
            'delivery_latitude' => $coords['lat'] + fake()->randomFloat(4, -0.03, 0.03),
            'delivery_longitude' => $coords['lng'] + fake()->randomFloat(4, -0.03, 0.03),
            'buyer_protection_until' => $buyerProtectionUntil,
            'cod_collected' => $codCollected,
            'placed_at' => $placedAt,
        ]);

        foreach ($lines as $line) {
            OrderItem::create([
                'order_id' => $order->id,
                'part_id' => $line['part']->id,
                'title_snapshot' => $line['part']->title,
                'price_snapshot' => $line['part']->price,
                'quantity' => $line['qty'],
            ]);
        }

        $this->writeStatusHistory($order, $status, $placedAt, $customer, $merchant, $driver, $admin);

        if ($withLocations && $driver !== null) {
            $this->writeDriverLocations($order, $driver, $coords, $status);
        }

        if ($withReview) {
            $this->writeReview($order, $customer, $merchant);
        }

        return $order;
    }

    /**
     * Emit the status-history trail that leads to $final, timestamped forward
     * from $placedAt. Mirrors the state machine in API_CONTRACT.md.
     */
    private function writeStatusHistory(
        Order $order,
        OrderStatus $final,
        Carbon $placedAt,
        User $customer,
        User $merchant,
        ?User $driver,
        ?User $admin,
    ): void {
        /** @var list<array{status: OrderStatus, by: ?User, note: ?string}> $trail */
        $trail = [['status' => OrderStatus::Pending, 'by' => $customer, 'note' => 'Order placed (COD).']];

        $path = match ($final) {
            OrderStatus::Pending => [],
            OrderStatus::Accepted => [OrderStatus::Accepted],
            OrderStatus::ReadyForPickup => [OrderStatus::Accepted, OrderStatus::ReadyForPickup],
            OrderStatus::OutForDelivery => [OrderStatus::Accepted, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery],
            OrderStatus::Delivered => [OrderStatus::Accepted, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Delivered],
            OrderStatus::Completed => [OrderStatus::Accepted, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Delivered, OrderStatus::Completed],
            OrderStatus::Cancelled => [OrderStatus::Cancelled],
            OrderStatus::Rejected => [OrderStatus::Rejected],
            OrderStatus::UnderReview => [OrderStatus::Accepted, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Delivered, OrderStatus::UnderReview],
        };

        foreach ($path as $step) {
            $trail[] = [
                'status' => $step,
                'by' => $this->actorFor($step, $customer, $merchant, $driver, $admin),
                'note' => $this->noteFor($step),
            ];
        }

        $ts = $placedAt->copy();
        foreach ($trail as $i => $entry) {
            if ($i > 0) {
                $ts = $ts->copy()->addHours(random_int(2, 10));
            }
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $entry['status'],
                'note' => $entry['note'],
                'changed_by' => $entry['by']?->id,
                'created_at' => $ts,
            ]);
        }
    }

    private function actorFor(OrderStatus $status, User $customer, User $merchant, ?User $driver, ?User $admin): ?User
    {
        return match ($status) {
            OrderStatus::Accepted, OrderStatus::Rejected, OrderStatus::ReadyForPickup => $merchant,
            OrderStatus::OutForDelivery, OrderStatus::Delivered => $driver ?? $merchant,
            OrderStatus::Cancelled => $customer,
            OrderStatus::Completed => $admin ?? $customer,
            OrderStatus::UnderReview => $customer,
            default => $customer,
        };
    }

    private function noteFor(OrderStatus $status): ?string
    {
        return match ($status) {
            OrderStatus::Accepted => 'Merchant accepted the order.',
            OrderStatus::ReadyForPickup => 'Order packed and ready for pickup.',
            OrderStatus::OutForDelivery => 'Driver picked up the order and is on the way.',
            OrderStatus::Delivered => 'Order delivered; COD collected.',
            OrderStatus::Completed => 'Buyer-protection window elapsed; order completed.',
            OrderStatus::Cancelled => 'Customer cancelled the order.',
            OrderStatus::Rejected => 'Merchant could not fulfil the order.',
            OrderStatus::UnderReview => 'Customer opened a return; order under review.',
            default => null,
        };
    }

    /**
     * @param array{lat: float, lng: float} $dest
     */
    private function writeDriverLocations(Order $order, User $driver, array $dest, OrderStatus $status): void
    {
        // Trace a few points converging on the delivery destination.
        $start = ['lat' => $dest['lat'] - 0.06, 'lng' => $dest['lng'] - 0.05];
        $points = 5;
        $base = now()->subMinutes($points * 6);

        for ($i = 0; $i <= $points; $i++) {
            $t = $i / $points;
            DriverLocation::create([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'latitude' => $start['lat'] + ($dest['lat'] - $start['lat']) * $t + fake()->randomFloat(5, -0.002, 0.002),
                'longitude' => $start['lng'] + ($dest['lng'] - $start['lng']) * $t + fake()->randomFloat(5, -0.002, 0.002),
                'recorded_at' => $base->copy()->addMinutes($i * 6),
            ]);
        }
    }

    private function writeReview(Order $order, User $customer, User $merchant): void
    {
        Review::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'rating' => random_int(4, 5),
            'comment' => fake()->randomElement([
                'Fast delivery and the part fit perfectly. Recommended shop.',
                'Good communication and fair price. Will buy again.',
                'Part was exactly as described, genuine OEM.',
            ]),
            'status' => ReviewStatus::Approved,
        ]);
    }

    /**
     * 2–3 open reverse-auction requests, each with several competing bids from
     * different merchants (UC-07 / UC-13).
     *
     * @param \Illuminate\Support\Collection<int, User> $customers
     * @param \Illuminate\Support\Collection<int, User> $merchants
     */
    private function seedPartRequests(
        \Illuminate\Support\Collection $customers,
        \Illuminate\Support\Collection $merchants,
    ): int {
        $expiryHours = (int) Setting::get('part_request_expiry_hours', 48);
        $vehicles = Vehicle::query()->orderBy('id')->get();
        $categories = Category::query()->whereNotNull('parent_id')->get();

        /** @var list<array{name: string, desc: string}> $specs */
        $specs = [
            ['name' => 'Front left headlight for Toyota Corolla 2016', 'desc' => 'Original or good used, must not be cracked. Tripoli area preferred.'],
            ['name' => 'Alternator for Hyundai Sonata 2018', 'desc' => 'Working alternator, ready to install. Benghazi or shipped.'],
            ['name' => 'Rear brake discs for Kia Sportage 2019', 'desc' => 'Pair of rear discs, new or refurbished only.'],
        ];

        $created = 0;
        foreach ($specs as $i => $spec) {
            $customer = $customers[$i % $customers->count()];
            $vehicle = $vehicles->isNotEmpty() ? $vehicles[$i % $vehicles->count()] : null;
            $category = $categories->isNotEmpty() ? $categories[$i % $categories->count()] : null;

            $request = PartRequest::create([
                'customer_id' => $customer->id,
                'category_id' => $category?->id,
                'vehicle_id' => $vehicle?->id,
                'vin' => $i === 0 ? 'JTDBR32E160123456' : null,
                'part_name' => $spec['name'],
                'description' => $spec['desc'],
                'photo_path' => 'part_requests/req-' . ($i + 1) . '.jpg',
                'status' => PartRequestStatus::Open,
                'expires_at' => now()->addHours($expiryHours - $i * 4),
            ]);
            $created++;

            // Competing bids from 2–3 distinct merchants.
            $bidderCount = min(random_int(2, 3), $merchants->count());
            for ($b = 0; $b < $bidderCount; $b++) {
                $merchant = $merchants[($i + $b) % $merchants->count()];
                Bid::create([
                    'part_request_id' => $request->id,
                    'merchant_id' => $merchant->id,
                    'price' => random_int(120, 900),
                    'condition' => [PartCondition::Used, PartCondition::Refurbished, PartCondition::New][$b % 3],
                    'availability' => fake()->randomElement(['In stock', 'Available in 2 days', 'Order on request']),
                    'photo_path' => 'bids/bid-' . (($i * 3 + $b) % 9 + 1) . '.jpg',
                    'status' => BidStatus::Submitted,
                ]);
            }
        }

        return $created;
    }

    /**
     * One customer↔merchant conversation and one customer↔specialist
     * conversation flagged for supervision (UC-08 / UC-18).
     *
     * @param \Illuminate\Support\Collection<int, User> $customers
     * @param \Illuminate\Support\Collection<int, User> $merchants
     */
    private function seedConversations(
        \Illuminate\Support\Collection $customers,
        \Illuminate\Support\Collection $merchants,
        ?User $specialist,
    ): void {
        $customer = $customers[0];
        $merchant = $merchants[0];
        $part = Part::query()->where('merchant_id', $merchant->id)->first();

        // --- Ordinary consultation with a merchant --------------------------
        $convo = Conversation::create([
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'specialist_id' => null,
            'part_id' => $part?->id,
            'subject' => 'Compatibility question',
            'is_flagged' => false,
            'flagged_reason' => null,
            'last_message_at' => now()->subMinutes(30),
        ]);

        $this->writeMessages($convo, [
            [$customer, 'Hello, will this part fit a 2017 Corolla?', now()->subMinutes(50)],
            [$merchant, 'Yes, it fits 2015–2018 models. In stock now.', now()->subMinutes(45)],
            [$customer, 'Great, I will place an order today. Thank you.', now()->subMinutes(30)],
        ]);

        // --- Specialist consultation, flagged for supervisor review ---------
        if ($specialist !== null) {
            $flagged = Conversation::create([
                'customer_id' => $customers[1 % $customers->count()]->id,
                'merchant_id' => null,
                'specialist_id' => $specialist->id,
                'part_id' => null,
                'subject' => 'Engine noise diagnosis',
                'is_flagged' => true,
                'flagged_reason' => 'Auto-flagged: shared external contact details, pending supervisor review (FR-18).',
                'last_message_at' => now()->subMinutes(10),
            ]);

            $this->writeMessages($flagged, [
                [$customers[1 % $customers->count()], 'My engine makes a ticking sound on cold start, what could it be?', now()->subMinutes(25)],
                [$specialist, 'Likely hydraulic lifters or low oil pressure. When did you last change the oil?', now()->subMinutes(20)],
                [$customers[1 % $customers->count()], 'Can we continue on WhatsApp 09xxxxxxx? Easier for me.', now()->subMinutes(12)],
                [$specialist, 'Please keep the chat here so the platform can support you. I can help fully in-app.', now()->subMinutes(10)],
            ]);
        }
    }

    /**
     * @param list<array{0: User, 1: string, 2: Carbon}> $rows
     */
    private function writeMessages(Conversation $conversation, array $rows): void
    {
        foreach ($rows as $i => [$sender, $body, $at]) {
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $body,
                'image_path' => null,
                // Everyone but the last message is read.
                'read_at' => $i < count($rows) - 1 ? $at->copy()->addMinutes(1) : null,
                'created_at' => $at,
            ]);
        }
    }

    /**
     * A delivered order that the customer disputes: order flips to under_review
     * and a ReturnRequest (under_review) with evidence images is opened.
     *
     * @param \Illuminate\Support\Collection<int, User> $customers
     * @param \Illuminate\Support\Collection<int, User> $merchants
     * @param \Illuminate\Support\Collection<int, User> $drivers
     */
    private function seedReturnUnderReview(
        \Illuminate\Support\Collection $customers,
        \Illuminate\Support\Collection $merchants,
        \Illuminate\Support\Collection $drivers,
        ?User $admin,
        int $deliveryFee,
        int $protectionHours,
    ): void {
        $customer = $customers[2 % $customers->count()];
        $merchant = $merchants[4 % $merchants->count()];
        $driver = $drivers[0];

        $order = $this->makeOrder(
            $customer, $merchant, $driver, OrderStatus::UnderReview,
            $deliveryFee, $protectionHours, $admin, placedDaysAgo: 2, withLocations: true, codCollected: true, withinProtection: true,
        );

        $return = ReturnRequest::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'reason' => 'Part does not match description',
            'description' => 'The alternator I received is a different model number than the listing and does not fit my car.',
            'status' => ReturnStatus::UnderReview,
            'resolved_by' => null,
            'resolution_note' => null,
        ]);

        foreach ([1, 2] as $n) {
            ReturnRequestImage::create([
                'return_request_id' => $return->id,
                'path' => "returns/return-$n.jpg",
            ]);
        }
    }

    /**
     * Roll approved reviews up into each merchant's cached rating snapshot
     * (merchant_profiles.avg_rating / ratings_count) so the catalog and shop
     * pages show believable ratings.
     */
    private function recomputeMerchantRatings(): void
    {
        $merchants = User::query()->where('role', Role::Merchant->value)->with('merchantProfile')->get();

        foreach ($merchants as $merchant) {
            $profile = $merchant->merchantProfile;
            if ($profile === null) {
                continue;
            }

            $approved = Review::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', ReviewStatus::Approved->value)
                ->get();

            $count = $approved->count();
            $avg = $count > 0 ? round($approved->avg('rating'), 2) : 0;

            $profile->update([
                'avg_rating' => $avg,
                'ratings_count' => $count,
            ]);
        }
    }

    private function nextCode(Carbon $placedAt): string
    {
        return sprintf('RB-%s-%06d', $placedAt->format('Y'), $this->orderSeq++);
    }
}
