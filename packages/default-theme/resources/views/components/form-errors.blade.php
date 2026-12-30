{{-- All errors of a form. --}}
@use('Pkp\Core\Support\FormField')
@props([
    /** They lead to their fields, if these have the ids of the inputs in system/ */
    'withLinks' => false,
])

@if ($errors->any())
    <div id="formErrors" role="alert">
        <span class="pkp_form_error">{{ __('form.errorsOccurred') }}:</span>
        <ul class="pkp_form_error_list">
            @foreach ($errors->keys() as $key)
                @foreach ($errors->get($key) as $error)
                    <li>@if ($withLinks)<a href="#{{ new FormField($key)->id }}">{{ $error }}</a>@else{{ $error }}@endif</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
