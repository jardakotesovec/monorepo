{{-- All errors of a form. --}}
@use('Pkp\Core\Support\FormField')
@props([
    /** They lead to their fields */
    'withLinks' => false,
])

@if ($errors->any())
    <div class="system-errors">
        <div class="system-form-error" role="alert">
            @if ($withLinks)
                <p>{{ __('form.errorsOccurred') }}:</p>
                <ul>
                    @foreach ($errors->keys() as $key)
                        @foreach ($errors->get($key) as $error)
                            <li><a href="#{{ new FormField($key)->id }}">{{ $error }}</a></li>
                        @endforeach
                    @endforeach
                </ul>
            @else
                @foreach (array_unique($errors->all()) as $error)
                    <p>{{ $error }}</p>
                @endforeach
            @endif
        </div>
    </div>
@endif
