@extends('layouts.portal')

@section('title', __('Return :code', ['code' => $dispute->order?->code ?? '']))
@section('page_title', __('portal.disputes'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Return request') }} — {{ $dispute->order?->code ?? '—' }}</h1>
            <p class="rb-page-sub">@include('layouts.partials.badge', ['status' => $dispute->status])</p>
        </div>
        <a href="{{ route('admin.disputes.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-grid-2">
        <div>
            <div class="rb-card rb-mb-3">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Dispute details') }}</h2></div>
                <div class="rb-card-body">
                    <dl class="rb-dl">
                        <dt>{{ __('Customer') }}</dt><dd>{{ $dispute->customer?->name ?? '—' }}</dd>
                        <dt>{{ __('Merchant') }}</dt><dd>{{ $dispute->order?->merchant?->name ?? '—' }}</dd>
                        <dt>{{ __('Order total') }}</dt><dd class="rb-money">{{ number_format((float) ($dispute->order?->total ?? 0), 2) }} LYD</dd>
                        <dt>{{ __('Reason') }}</dt><dd>{{ $dispute->reason }}</dd>
                        <dt>{{ __('Description') }}</dt><dd>{{ $dispute->description ?: '—' }}</dd>
                        <dt>{{ __('Filed') }}</dt><dd>{{ $dispute->created_at?->format('Y-m-d H:i') }}</dd>
                    </dl>

                    @if($dispute->resolution_note)
                        <div class="rb-alert rb-alert-info" style="margin-top:16px">
                            ℹ <strong>{{ __('Resolution') }}:</strong> {{ $dispute->resolution_note }}
                            @if($dispute->resolver) — {{ $dispute->resolver->name }} @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Evidence') }}</h2></div>
                <div class="rb-card-body">
                    @if($dispute->images->isEmpty())
                        <p class="rb-text-muted rb-mb-0">{{ __('No images attached.') }}</p>
                    @else
                        <div class="rb-preview-grid">
                            @foreach($dispute->images as $image)
                                <div class="rb-preview"><img src="{{ asset('storage/'.$image->path) }}" alt=""></div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Decision') }}</h2></div>
            <div class="rb-card-body">
                @if($dispute->status->value === 'under_review')
                    <form method="POST" action="{{ route('admin.disputes.approve', $dispute) }}" class="rb-mb-3">
                        @csrf @method('PATCH')
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="approve_note">{{ __('Note (optional)') }}</label>
                            <textarea id="approve_note" name="note" class="rb-textarea" maxlength="500"></textarea>
                        </div>
                        <button type="submit" class="rb-btn rb-btn-success rb-btn-block"
                                onclick="return confirm('{{ __('Approve the return and refund the buyer?') }}')">
                            ✓ {{ __('Approve return (refund)') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.disputes.reject', $dispute) }}">
                        @csrf @method('PATCH')
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="reject_note">{{ __('Reason') }} <span class="rb-req">*</span></label>
                            <textarea id="reject_note" name="note" class="rb-textarea @error('note') is-invalid @enderror"
                                      maxlength="500" required>{{ old('note') }}</textarea>
                            @error('note') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="rb-btn rb-btn-danger rb-btn-block">✕ {{ __('Reject return') }}</button>
                    </form>
                @else
                    <div class="rb-alert rb-alert-info rb-mb-0">
                        ℹ {{ __('This dispute has been resolved as :status.', ['status' => $dispute->status->label()]) }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
