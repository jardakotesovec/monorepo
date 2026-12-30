{{-- What the managers added to the home page. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
])

@if (! $context->additional_home_content->isEmpty())
    <div class="additional_content"><x-html :value="$context->additional_home_content" trusted /></div>
@endif
