@props(['heading', 'funders'])

<x-metadata-blocks.default slug="funders" :$heading :title="__('submission.funders')">
    <ul class="metadata-funders">
        @foreach ($funders as $funder)
            <li>
                @if ($funder->ror)
                    <a class="link" href="{{ $funder->ror }}">{{ $funder->displayName() }} <x-icons.ror /></a>
                @else
                    {{ $funder->displayName() }}
                @endif
                @foreach ($funder->grants as $grant)
                    <div class="metadata-funder-grant">
                        @if (filled($grant['grantName'] ?? null))
                            <div>{{ $grant['grantName'] }}</div>
                        @endif
                        @if (filled($grant['grantNumber'] ?? null))
                            <div>{{ __('submission.funders.funder.grant.number') }} {{ $grant['grantNumber'] }}</div>
                        @endif
                        @if (filled($grant['grantDoi'] ?? null))
                            <div>
                                {{ __('submission.funders.funder.grant.doi') }}
                                <a class="link" href="https://doi.org/{{ $grant['grantDoi'] }}">https://doi.org/{{ $grant['grantDoi'] }}</a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </li>
        @endforeach
    </ul>
</x-metadata-blocks.default>
