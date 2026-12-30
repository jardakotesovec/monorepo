{{-- The form for a comment. --}}
@props(['action'])

<div class="PkpCommentsNew">
    <form method="post" action="{{ $action }}">
        @csrf
        <div class="PkpTextarea PkpCommentsNewInput">
            <label for="new-comment" class="PkpTextarea__label pkp_screen_reader">{{ __('userComment.addYourComment') }}</label>
            <textarea id="new-comment" name="text" class="PkpTextarea__element" placeholder="{{ __('userComment.addYourComment') }}" required @error('text') aria-invalid="true" aria-describedby="new-comment-error" @enderror>{{ old('text') }}</textarea>
        </div>
        @error('text')
            <div class="pkp_form_error" id="new-comment-error">{{ $message }}</div>
        @enderror
        <button class="PkpButton PkpCommentsNewSubmit">{{ __('form.submit') }}</button>
    </form>
</div>
