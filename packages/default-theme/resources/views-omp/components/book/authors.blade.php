{{-- Who wrote the book or chapter: up to four below each other with all that is known, more of them in one line. --}}
@props([
    /** @var iterable<Pkp\Core\Models\Contributor> */
    'authors',
    /** They are the editors of an edited volume */
    'areEditors' => false,
])
@php($nameOf = fn ($author) => $areEditors ? __('submission.editorName', ['editorName' => $author->name()]) : $author->name())

<div class="item authors">
    <h2 class="pkp_screen_reader">{{ __('submission.authors') }}</h2>
    @if (count($authors) < 5)
        @foreach ($authors as $author)
            <div class="sub_item">
                <div class="label">{{ $nameOf($author) }}</div>
                @if ($author->affiliations->isNotEmpty())
                    <div class="value affiliation">
                        @foreach ($author->affiliations as $affiliation)
                            @if (filled($affiliation->displayName()))
                                <span>{{ $affiliation->displayName() }}</span>
                            @endif
                            @if ($affiliation->ror)
                                <a href="{{ $affiliation->ror }}" aria-label="ROR"><x-icons.ror /></a>
                            @endif
                            {{ $loop->last ? '' : __('common.commaListSeparator') }}
                        @endforeach
                    </div>
                @endif
                <span class="contributor_roles">
                    @foreach ($author->roles as $role)
                        <span class="value"><x-text :value="$role->name" /></span>{{ $loop->last ? '' : __('common.commaListSeparator') }}
                    @endforeach
                </span>
                @if ($author->orcid)
                    <span class="orcid">
                        @if ($author->is_orcid_verified)
                            <x-icons.orcid />
                        @else
                            <x-icons.orcid-unauthenticated />
                        @endif
                        <a href="{{ $author->orcid }}" target="_blank" rel="noopener">{{ $author->orcid }}</a>
                    </span>
                @endif
                @if ($author->creditRoles->isNotEmpty())
                    <span class="credit_roles">
                        @foreach ($author->creditRoles as $role)
                            <span class="value">{{ $role->name() }}@if ($role->credit->credit_degree)&nbsp;({{ $role->credit->credit_degree->label() }})@endif</span>{{ $loop->last ? '' : __('common.commaListSeparator') }}
                        @endforeach
                    </span>
                @endif
            </div>
        @endforeach
    @else
        @foreach ($authors as $author)
            @php($affiliations = $author->affiliations->map->displayName()->filter()->implode(', '))
            {{-- In one line, as every space before a separator would be seen. --}}
            <span class="label">{{ $nameOf($author) }}</span>@if ($affiliations !== ''){{ __('common.commaListSeparator') }}<span class="value">{{ $affiliations }}</span>@endif{{ $loop->last ? '' : __('submission.authorListSeparator') }}
        @endforeach
    @endif
</div>
