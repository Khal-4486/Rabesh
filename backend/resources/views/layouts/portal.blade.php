@php
    /** @var \App\Models\User $portalUser */
    $portalUser = auth()->user();
    $locale = session('locale', app()->getLocale() ?: 'ar');
    app()->setLocale($locale);
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $isAdmin = $portalUser?->isAdmin() ?? false;
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('portal.'.($isAdmin ? 'oversight' : 'operations'))) · {{ __('portal.app_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="rb-app" id="rbApp">
    <div class="rb-backdrop" onclick="rbToggleNav(false)"></div>

    @include('layouts.partials.sidebar', ['portalUser' => $portalUser, 'isAdmin' => $isAdmin])

    <div class="rb-main">
        <header class="rb-topbar">
            <button type="button" class="rb-menu-toggle" onclick="rbToggleNav()" aria-label="Menu">☰</button>
            <div class="rb-topbar-title">@yield('page_title', __('portal.dashboard'))</div>
            <div class="rb-topbar-spacer"></div>

            {{-- Language toggle (RTL/LTR) --}}
            <div class="rb-lang-toggle" role="group" aria-label="Language">
                <a href="{{ route('locale.switch', 'ar') }}" class="{{ $locale === 'ar' ? 'is-active' : '' }}">ع</a>
                <a href="{{ route('locale.switch', 'en') }}" class="{{ $locale === 'en' ? 'is-active' : '' }}">EN</a>
            </div>

            <div class="rb-user">
                <div class="rb-avatar">
                    @if($portalUser?->avatar_path)
                        <img src="{{ asset('storage/'.$portalUser->avatar_path) }}" alt="">
                    @else
                        {{ strtoupper(mb_substr($portalUser?->name ?? '?', 0, 1)) }}
                    @endif
                </div>
                <div class="rb-user-meta">
                    <div class="rb-user-name">{{ $portalUser?->name }}</div>
                    <div class="rb-user-role">{{ $portalUser?->role->label() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rb-logout-btn" title="{{ __('portal.logout') }}" aria-label="{{ __('portal.logout') }}">⏻</button>
                </form>
            </div>
        </header>

        <main class="rb-content">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<script>
    function rbToggleNav(force) {
        var app = document.getElementById('rbApp');
        if (typeof force === 'boolean') {
            app.classList.toggle('is-nav-open', force);
        } else {
            app.classList.toggle('is-nav-open');
        }
    }
    // Confirm dangerous actions declaratively.
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (f.dataset && f.dataset.confirm) {
            if (!window.confirm(f.dataset.confirm)) {
                e.preventDefault();
            }
        }
    });
</script>
@stack('scripts')
</body>
</html>
