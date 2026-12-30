<x-metadata-blocks.default slug="funding" heading="h2" :title="__('plugins.funding.title')">
    @if (filled($role))
        <p>{{ $role }}</p>
    @endif
    @if ($grants->isNotEmpty())
        <ul>
            @foreach ($grants as $grant)
                <li>{{ $grant->funder }}@if ($grant->number), {{ $grant->number }}@endif</li>
            @endforeach
        </ul>
    @endif
</x-metadata-blocks.default>
