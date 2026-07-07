@if(session('success') || session('error') || session('warning') || session('info') || $errors->any())
    <div class="rb-alerts">
        @if(session('success'))
            <div class="rb-alert rb-alert-success">✓ {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rb-alert rb-alert-error">✕ {{ session('error') }}</div>
        @endif
        @if(session('warning'))
            <div class="rb-alert rb-alert-warning">⚠ {{ session('warning') }}</div>
        @endif
        @if(session('info'))
            <div class="rb-alert rb-alert-info">ℹ {{ session('info') }}</div>
        @endif
        @if($errors->any())
            <div class="rb-alert rb-alert-error">
                <div>
                    <strong>{{ __('Please correct the following:') }}</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endif
