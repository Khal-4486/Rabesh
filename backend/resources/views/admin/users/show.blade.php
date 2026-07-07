@extends('layouts.portal')

@section('title', $user->name)
@section('page_title', __('portal.users'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ $user->name }}</h1>
            <p class="rb-page-sub">
                {{ $user->role->label() }} · @include('layouts.partials.badge', ['status' => $user->status])
            </p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-grid-2">
        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Account') }}</h2></div>
            <div class="rb-card-body">
                <dl class="rb-dl">
                    <dt>{{ __('Email') }}</dt><dd>{{ $user->email }}</dd>
                    <dt>{{ __('Phone') }}</dt><dd>{{ $user->phone }}</dd>
                    <dt>{{ __('Role') }}</dt><dd>{{ $user->role->label() }}</dd>
                    <dt>{{ __('portal.status') }}</dt><dd>@include('layouts.partials.badge', ['status' => $user->status])</dd>
                    <dt>{{ __('Locale') }}</dt><dd>{{ strtoupper($user->locale) }}</dd>
                    <dt>{{ __('Joined') }}</dt><dd>{{ $user->created_at?->format('Y-m-d H:i') }}</dd>
                    <dt>{{ __('Last login') }}</dt><dd>{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </dl>
                <div style="margin-top:18px">
                    @include('admin.users._actions', ['user' => $user])
                </div>
            </div>
        </div>

        @if($user->merchantProfile)
            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Merchant profile') }}</h2></div>
                <div class="rb-card-body">
                    <dl class="rb-dl">
                        <dt>{{ __('Shop') }}</dt><dd>{{ $user->merchantProfile->shop_name }}</dd>
                        <dt>{{ __('City') }}</dt><dd>{{ $user->merchantProfile->city ?? '—' }}</dd>
                        <dt>{{ __('Address') }}</dt><dd>{{ $user->merchantProfile->address ?? '—' }}</dd>
                        <dt>{{ __('Rating') }}</dt>
                        <dd>
                            <span class="rb-stars">
                                @for($i = 1; $i <= 5; $i++)<span class="{{ $i <= round($user->merchantProfile->avg_rating) ? '' : 'is-off' }}">★</span>@endfor
                            </span>
                            {{ number_format((float) $user->merchantProfile->avg_rating, 2) }}
                            <span class="rb-cell-muted">({{ $user->merchantProfile->ratings_count }})</span>
                        </dd>
                        <dt>{{ __('Description') }}</dt><dd>{{ $user->merchantProfile->description ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        @endif
    </div>
@endsection
