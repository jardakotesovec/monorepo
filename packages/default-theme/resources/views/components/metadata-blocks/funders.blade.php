@props(['heading', 'funders'])

<section class="item funders" id="funding-data">
    <{{ $heading }} class="label">{{ __('submission.funders') }}</{{ $heading }}>
    <div class="value">
        <ul>
            @foreach ($funders as $funder)
                <li>
                    <span class="funder">
                        {{ $funder->displayName() }}
                        @if ($funder->ror)
                            <a href="{{ $funder->ror }}" aria-label="ROR"><x-icons.ror /></a>
                        @endif
                    </span>
                    @if ($funder->grants)
                        <ul>
                            @foreach ($funder->grants as $grant)
                                <li>
                                    @if (filled($grant['grantName'] ?? null))
                                        <span>{{ $grant['grantName'] }}</span><br>
                                    @endif
                                    @if (filled($grant['grantNumber'] ?? null))
                                        <span>{{ __('submission.funders.funder.grant.number') }} {{ $grant['grantNumber'] }}</span><br>
                                    @endif
                                    @if (filled($grant['grantDoi'] ?? null))
                                        <span>{{ __('submission.funders.funder.grant.doi') }} <a href="https://doi.org/{{ $grant['grantDoi'] }}">https://doi.org/{{ $grant['grantDoi'] }}</a></span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
