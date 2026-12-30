{{-- What the last form did. Controllers write it with `->with('status', __('…'))`, or 'error' if it did not work. --}}
@if (session('status'))
    <div class="cmp_notification" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="cmp_notification error" role="alert">{{ session('error') }}</div>
@endif
