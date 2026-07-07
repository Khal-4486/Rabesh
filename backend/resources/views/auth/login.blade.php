@php
    $locale = session('locale', app()->getLocale() ?: 'ar');
    app()->setLocale($locale);
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('portal.sign_in') }} · {{ __('portal.app_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="rb-auth">
    <div class="rb-auth-card">
        <div class="rb-auth-brand">
            <div class="rb-brand-logo">R</div>
            <div>
                <div class="rb-brand-name" style="color:var(--rb-text)">{{ __('portal.app_name') }}</div>
                <div class="rb-brand-sub" style="color:var(--rb-text-muted)">{{ __('portal.portal_name') }}</div>
            </div>
        </div>

        <h1 class="rb-auth-title">{{ __('portal.sign_in') }}</h1>
        <p class="rb-auth-sub">{{ __('portal.sign_in_subtitle') }}</p>

        @if(session('error'))
            <div class="rb-alert rb-alert-error rb-mb-2">✕ {{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="rb-alert rb-alert-success rb-mb-2">✓ {{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
            @csrf

            <div class="rb-field">
                <label class="rb-label" for="login">{{ __('portal.email_or_phone') }} <span class="rb-req">*</span></label>
                <input
                    id="login"
                    name="login"
                    type="text"
                    class="rb-input @error('login') is-invalid @enderror"
                    value="{{ old('login') }}"
                    autocomplete="username"
                    autofocus
                    required>
                @error('login') <span class="rb-error">{{ $message }}</span> @enderror
            </div>

            <div class="rb-field">
                <label class="rb-label" for="password">{{ __('portal.password') }} <span class="rb-req">*</span></label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="rb-input @error('password') is-invalid @enderror"
                    autocomplete="current-password"
                    required>
                @error('password') <span class="rb-error">{{ $message }}</span> @enderror
            </div>

            <label class="rb-checkbox rb-mb-2">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                {{ __('portal.remember_me') }}
            </label>

            <button type="submit" class="rb-btn rb-btn-primary rb-btn-block">{{ __('portal.sign_in') }}</button>
        </form>

        <div class="rb-auth-lang">
            <span class="rb-lang-toggle">
                <a href="{{ route('locale.switch', 'ar') }}" class="{{ $locale === 'ar' ? 'is-active' : '' }}">العربية</a>
                <a href="{{ route('locale.switch', 'en') }}" class="{{ $locale === 'en' ? 'is-active' : '' }}">English</a>
            </span>
        </div>

        <p class="rb-auth-foot">&copy; {{ date('Y') }} {{ __('portal.copyright') }}</p>
    </div>
</div>
</body>
</html>
