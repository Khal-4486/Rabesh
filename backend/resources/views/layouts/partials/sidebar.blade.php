@php
    use App\Enums\PartStatus;
    use App\Enums\ReturnStatus;
    use App\Enums\ReviewStatus;
    use App\Enums\UserStatus;

    // Lightweight badge counts for the admin nav (cheap COUNT queries).
    $badges = [];
    if ($isAdmin) {
        $badges = [
            'users' => \App\Models\User::where('status', UserStatus::Pending->value)->count(),
            'listings' => \App\Models\Part::where('status', PartStatus::Pending->value)->count(),
            'reviews' => \App\Models\Review::where('status', ReviewStatus::Pending->value)->count(),
            'disputes' => \App\Models\ReturnRequest::where('status', ReturnStatus::UnderReview->value)->count(),
            'chats' => \App\Models\Conversation::where('is_flagged', true)->count(),
        ];
    } else {
        $badges = [
            'orders' => \App\Models\Order::where('merchant_id', $portalUser->id)
                ->where('status', \App\Enums\OrderStatus::Pending->value)->count(),
        ];
    }

    $nav = fn (string $pattern) => request()->routeIs($pattern) ? 'is-active' : '';
@endphp
<aside class="rb-sidebar">
    <div class="rb-brand">
        <div class="rb-brand-logo">R</div>
        <div>
            <div class="rb-brand-name">{{ __('portal.app_name') }}</div>
            <div class="rb-brand-sub">{{ __('portal.portal_name') }}</div>
        </div>
    </div>

    <nav class="rb-nav">
        @if($isAdmin)
            <a href="{{ route('admin.dashboard') }}" class="rb-nav-link {{ $nav('admin.dashboard') }}">
                <span class="rb-nav-icon">▤</span> {{ __('portal.dashboard') }}
            </a>

            <div class="rb-nav-section">{{ __('portal.management') }}</div>
            <a href="{{ route('admin.users.index') }}" class="rb-nav-link {{ $nav('admin.users.*') }}">
                <span class="rb-nav-icon">◔</span> {{ __('portal.users') }}
                @if(($badges['users'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['users'] }}</span>@endif
            </a>

            <div class="rb-nav-section">{{ __('portal.oversight') }}</div>
            <a href="{{ route('admin.moderation.listings') }}" class="rb-nav-link {{ $nav('admin.moderation.listings*') }}">
                <span class="rb-nav-icon">▦</span> {{ __('portal.moderation') }}
                @if(($badges['listings'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['listings'] }}</span>@endif
            </a>
            <a href="{{ route('admin.moderation.reviews') }}" class="rb-nav-link {{ $nav('admin.moderation.reviews*') }}">
                <span class="rb-nav-icon">★</span> {{ __('portal.reviews') }}
                @if(($badges['reviews'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['reviews'] }}</span>@endif
            </a>
            <a href="{{ route('admin.disputes.index') }}" class="rb-nav-link {{ $nav('admin.disputes.*') }}">
                <span class="rb-nav-icon">⚖</span> {{ __('portal.disputes') }}
                @if(($badges['disputes'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['disputes'] }}</span>@endif
            </a>
            <a href="{{ route('admin.consultations.index') }}" class="rb-nav-link {{ $nav('admin.consultations.*') }}">
                <span class="rb-nav-icon">💬</span> {{ __('portal.consultations') }}
                @if(($badges['chats'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['chats'] }}</span>@endif
            </a>

            <div class="rb-nav-section">{{ __('portal.analytics') }}</div>
            <a href="{{ route('admin.analytics.index') }}" class="rb-nav-link {{ $nav('admin.analytics.*') }}">
                <span class="rb-nav-icon">▧</span> {{ __('portal.analytics') }}
            </a>
        @else
            <a href="{{ route('merchant.dashboard') }}" class="rb-nav-link {{ $nav('merchant.dashboard') }}">
                <span class="rb-nav-icon">▤</span> {{ __('portal.dashboard') }}
            </a>

            <div class="rb-nav-section">{{ __('portal.operations') }}</div>
            <a href="{{ route('merchant.inventory.index') }}" class="rb-nav-link {{ $nav('merchant.inventory.*') }}">
                <span class="rb-nav-icon">▦</span> {{ __('portal.inventory') }}
            </a>
            <a href="{{ route('merchant.requests.index') }}" class="rb-nav-link {{ $nav('merchant.requests.*') }}">
                <span class="rb-nav-icon">⇄</span> {{ __('portal.part_requests') }}
            </a>
            <a href="{{ route('merchant.orders.index') }}" class="rb-nav-link {{ $nav('merchant.orders.*') }}">
                <span class="rb-nav-icon">🛒</span> {{ __('portal.orders') }}
                @if(($badges['orders'] ?? 0) > 0)<span class="rb-nav-badge">{{ $badges['orders'] }}</span>@endif
            </a>
        @endif
    </nav>

    <div class="rb-sidebar-footer">
        {{ __('portal.app_tagline') }}<br>
        &copy; {{ date('Y') }} {{ __('portal.app_name') }}
    </div>
</aside>
