{{-- Who wrote the work: name, affiliations, roles, iD and what each of them did. If nobody has, their place stays. --}}
@props(['contributors'])

<section class="item authors">
    @if ($contributors->isNotEmpty())
        <h2 class="pkp_screen_reader">{{ __('article.authors') }}</h2>
        <ul class="authors">
            @foreach ($contributors as $contributor)
                <li>
                    <span class="name">{{ $contributor->name() }}</span>
                    @if ($contributor->affiliations->isNotEmpty())
                        <span class="affiliation">
                            @foreach ($contributor->affiliations as $affiliation)
                                @if (filled($affiliation->displayName()))
                                    <span>{{ $affiliation->displayName() }}</span>
                                @endif
                                @if ($affiliation->ror)
                                    <a href="{{ $affiliation->ror }}" aria-label="ROR"><x-icons.ror /></a>
                                @endif
                                {{ $loop->last ? '' : __('common.commaListSeparator') }}
                            @endforeach
                        </span>
                    @endif
                    <span class="contributor_roles">
                        @foreach ($contributor->roles as $role)
                            <span class="value"><x-text :value="$role->name" /></span>{{ $loop->last ? '' : __('common.commaListSeparator') }}
                        @endforeach
                    </span>
                    @if ($contributor->orcid)
                        <span class="orcid">
                            @if ($contributor->is_orcid_verified)
                                <x-icons.orcid />
                            @else
                                <x-icons.orcid-unauthenticated />
                            @endif
                            <a href="{{ $contributor->orcid }}" target="_blank" rel="noopener">{{ $contributor->orcid }}</a>
                        </span>
                    @endif
                    @if ($contributor->creditRoles->isNotEmpty())
                        <span class="credit_roles">
                            @foreach ($contributor->creditRoles as $role)
                                <span class="value">{{ $role->name() }}@if ($role->credit->credit_degree)&nbsp;({{ $role->credit->credit_degree->label() }})@endif</span>{{ $loop->last ? '' : __('common.commaListSeparator') }}
                            @endforeach
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
