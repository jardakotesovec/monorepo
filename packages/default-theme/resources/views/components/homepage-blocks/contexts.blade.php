{{-- The journals, presses or servers of the site. --}}
@php($kind = Pkp\Core\Application\ApplicationDefinition::current()->context()->table)
<div class="{{ $kind }}">
    <h2>{{ __('context.contexts') }}</h2>
    @if ($contexts->isEmpty())
        {{ __('site.noJournals') }}
    @else
        <ul>
            @foreach ($contexts as $context)
                @php($image = $thumbnails[$context->id])
                <li @if ($image) class="has_thumb" @endif>
                    @if ($image)
                        <div class="thumb"><a href="{{ url($context->path) }}"><img src="{{ $image['url'] }}" alt="{{ $image['altText'] ?: $context->name }}"></a></div>
                    @endif
                    <div class="body">
                        <h3><a href="{{ url($context->path) }}" rel="bookmark"><x-text :value="$context->name" /></a></h3>
                        @if (! $context->description->isEmpty())
                            <div class="description"><x-html :value="$context->description" /></div>
                        @endif
                        <x-context-links :$context />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
