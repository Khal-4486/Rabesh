@extends('layouts.portal')

@section('title', $part->title)
@section('page_title', __('portal.moderation'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ $part->title }}</h1>
            <p class="rb-page-sub">
                @include('layouts.partials.badge', ['status' => $part->status])
                <span class="rb-text-muted">· {{ $part->merchant?->name }}</span>
            </p>
        </div>
        <a href="{{ route('admin.moderation.listings') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-grid-2">
        <div>
            <div class="rb-card rb-mb-3">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Photos') }}</h2></div>
                <div class="rb-card-body">
                    @if($part->images->isEmpty())
                        <p class="rb-text-muted rb-mb-0">{{ __('No photos.') }}</p>
                    @else
                        <div class="rb-preview-grid">
                            @foreach($part->images as $image)
                                <div class="rb-preview">
                                    <img src="{{ asset('storage/'.$image->path) }}" alt="">
                                    @if($image->is_primary)<span class="rb-preview-primary">{{ __('Cover') }}</span>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Details') }}</h2></div>
                <div class="rb-card-body">
                    <dl class="rb-dl">
                        <dt>{{ __('Category') }}</dt><dd>{{ $part->category?->name ?? '—' }}</dd>
                        <dt>{{ __('Condition') }}</dt><dd>{{ $part->condition->label() }}</dd>
                        <dt>{{ __('Brand') }}</dt><dd>{{ $part->brand ?? '—' }}</dd>
                        <dt>{{ __('OEM number') }}</dt><dd>{{ $part->oem_number ?? '—' }}</dd>
                        <dt>{{ __('Price') }}</dt><dd class="rb-money">{{ number_format((float) $part->price, 2) }} {{ $part->currency }}</dd>
                        <dt>{{ __('Stock') }}</dt><dd>{{ $part->stock }}</dd>
                        <dt>{{ __('City') }}</dt><dd>{{ $part->city }}</dd>
                        <dt>{{ __('Fits') }}</dt>
                        <dd>
                            @forelse($part->compatibleVehicles as $v)
                                <span class="rb-badge is-slate">{{ $v->label() }}</span>
                            @empty
                                —
                            @endforelse
                        </dd>
                        <dt>{{ __('Description') }}</dt><dd>{{ $part->description }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Moderation decision') }}</h2></div>
            <div class="rb-card-body">
                @if($part->status->value === 'pending')
                    <form method="POST" action="{{ route('admin.moderation.listings.approve', $part) }}" class="rb-mb-3">
                        @csrf @method('PATCH')
                        <button type="submit" class="rb-btn rb-btn-success rb-btn-block">✓ {{ __('Approve listing') }}</button>
                    </form>

                    <form method="POST" action="{{ route('admin.moderation.listings.reject', $part) }}">
                        @csrf @method('PATCH')
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="reason">{{ __('Rejection reason') }} <span class="rb-req">*</span></label>
                            <textarea id="reason" name="reason" class="rb-textarea @error('reason') is-invalid @enderror"
                                      maxlength="500" required>{{ old('reason') }}</textarea>
                            @error('reason') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="rb-btn rb-btn-danger rb-btn-block">✕ {{ __('Reject listing') }}</button>
                    </form>
                @else
                    <div class="rb-alert rb-alert-info rb-mb-0">
                        ℹ {{ __('This listing is :status and no longer in the queue.', ['status' => $part->status->label()]) }}
                    </div>
                    @if($part->rejected_reason)
                        <p class="rb-text-muted" style="margin-top:12px"><strong>{{ __('Reason') }}:</strong> {{ $part->rejected_reason }}</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
