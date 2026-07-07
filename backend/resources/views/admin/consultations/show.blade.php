@extends('layouts.portal')

@section('title', $conversation->subject ?: __('Conversation'))
@section('page_title', __('portal.consultations'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ $conversation->subject ?: __('(no subject)') }}</h1>
            <p class="rb-page-sub">
                @if($conversation->is_flagged)
                    <span class="rb-badge is-red">{{ __('Flagged') }}</span>
                    @if($conversation->flagged_reason)<span class="rb-text-muted">— {{ $conversation->flagged_reason }}</span>@endif
                @else
                    <span class="rb-badge is-green">{{ __('Clear') }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('admin.consultations.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-grid-2">
        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Transcript') }}</h2></div>
            <div class="rb-card-body">
                @if($conversation->messages->isEmpty())
                    <p class="rb-text-muted rb-mb-0">{{ __('No messages in this conversation.') }}</p>
                @else
                    <div class="rb-chat">
                        @foreach($conversation->messages as $message)
                            @php $isCustomer = $message->sender_id === $conversation->customer_id; @endphp
                            <div class="rb-msg {{ $isCustomer ? 'is-left' : 'is-right' }}">
                                @if($message->body){{ $message->body }}@endif
                                @if($message->image_path)
                                    <img src="{{ asset('storage/'.$message->image_path) }}" alt="">
                                @endif
                                <div class="rb-msg-meta">
                                    {{ $message->sender?->name ?? __('Unknown') }} · {{ $message->created_at?->format('Y-m-d H:i') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Take action') }}</h2></div>
            <div class="rb-card-body">
                @php
                    $participants = collect([
                        $conversation->customer, $conversation->merchant, $conversation->specialist,
                    ])->filter();
                @endphp

                <form method="POST" action="{{ route('admin.consultations.action', $conversation) }}" id="rbActionForm">
                    @csrf
                    <div class="rb-field rb-mb-2">
                        <label class="rb-label" for="action">{{ __('Action') }} <span class="rb-req">*</span></label>
                        <select id="action" name="action" class="rb-select" onchange="rbToggleTarget()" required>
                            <option value="clear">{{ __('Clear flag') }}</option>
                            <option value="warn">{{ __('Warn participant') }}</option>
                            <option value="ban">{{ __('Ban participant') }}</option>
                        </select>
                    </div>

                    <div class="rb-field rb-mb-2" id="rbTargetField" style="display:none">
                        <label class="rb-label" for="target_user_id">{{ __('Participant') }}</label>
                        <select id="target_user_id" name="target_user_id" class="rb-select">
                            <option value="">{{ __('Select participant') }}</option>
                            @foreach($participants as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->role->label() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rb-field rb-mb-2">
                        <label class="rb-label" for="note">{{ __('Note (optional)') }}</label>
                        <textarea id="note" name="note" class="rb-textarea" maxlength="500">{{ old('note') }}</textarea>
                    </div>

                    <button type="submit" class="rb-btn rb-btn-primary rb-btn-block"
                            onclick="return confirm('{{ __('portal.confirm') }}')">{{ __('Apply action') }}</button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function rbToggleTarget() {
            var action = document.getElementById('action').value;
            var field = document.getElementById('rbTargetField');
            var target = document.getElementById('target_user_id');
            var needsTarget = action === 'warn' || action === 'ban';
            field.style.display = needsTarget ? 'flex' : 'none';
            target.required = needsTarget;
        }
        rbToggleTarget();
    </script>
    @endpush
@endsection
