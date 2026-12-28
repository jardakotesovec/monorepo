{{-- An author with affiliations, roles and biography. --}}
@props(['contributor'])

<div class="author-detail">
    <div class="author-detail-top">
        <h4 class="author-detail-name">
            {{ $contributor->name() }}
            @if ($contributor->orcid)
                <x-orcid-link class="author-detail-orcid" :name="$contributor->name()" :orcid="$contributor->orcid" :is-verified="$contributor->is_orcid_verified" />
            @endif
        </h4>
        @if ($contributor->roles->isNotEmpty())
            <div class="author-detail-roles">{{ $contributor->roles->map(fn ($role) => (string) $role->name)->implode(__('common.commaListSeparator')) }}</div>
        @endif
        @if ($contributor->affiliations->isNotEmpty())
            <div class="author-detail-affiliations">
                @foreach ($contributor->affiliations as $affiliation)
                    <div class="author-detail-affiliation">
                        @if ($affiliation->ror)
                            <a class="author-detail-affiliation-link" href="{{ $affiliation->ror }}">
                                {{ $affiliation->displayName() }}
                                <x-icons.ror />
                            </a>
                        @else
                            {{ $affiliation->displayName() }}
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($contributor->creditRoles->isNotEmpty())
        <div class="author-detail-credit">
            <span class="sr-only">{{ __('submission.submit.creditRoles.label') }}</span>
            @foreach ($contributor->creditRoles as $role)
                <a class="author-detail-credit-role" href="{{ $role->credit_role_identifier }}">{{ $role->name() }}@if ($role->credit->credit_degree) ({{ $role->credit->credit_degree->label() }})@endif</a>@if (! $loop->last){{ __('common.commaListSeparator') }}@endif
            @endforeach
        </div>
    @endif

    @if (! $contributor->biography->isEmpty())
        <div class="author-detail-biography"><x-html :value="$contributor->biography" /></div>
    @endif
</div>
