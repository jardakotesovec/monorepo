{{-- What the last form did. Controllers write it with `->with('status', __('…'))`, or 'error' if it did not work. --}}
@if (session('status') || session('error'))
    <div class="page-container messages">
        @if (session('status'))
            <div class="messages-message" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="messages-message messages-message-error" role="alert">{{ session('error') }}</div>
        @endif
    </div>
@endif
