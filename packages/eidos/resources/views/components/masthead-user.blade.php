@props([
    /** @var Pkp\Core\Models\User */
    'user',
    /** @var iterable<Pkp\Core\Models\UserGroupMembership> in which the person had the role */
    'periods' => [],
])

@php
    $years = collect($periods)
        ->filter(fn ($period) => $period->date_start !== null || $period->date_end !== null)
        ->map(fn ($period) => trim(__($period->hasEnded() ? 'common.fromUntil' : 'plugins.themes.eidos.fromUntilCurrent', [
            'from' => $period->date_start?->year,
            'until' => $period->date_end?->year,
        ])));
@endphp

<div {{ $attributes->class('masthead-user') }}>
    <span class="masthead-user-name">
        {{ $user->name() }}
        @if (filled($user->orcid))
            <span class="masthead-user-orcid"><x-orcid-link :name="$user->name()" :orcid="$user->orcid" :is-verified="$user->is_orcid_verified" /></span>
        @endif
        @if ($years->isNotEmpty())
            <span class="masthead-user-years"><x-html inline :value="__('common.inParenthesis', ['text' => $years->implode(__('common.commaListSeparator'))])" /></span>
        @endif
    </span>
    @if (! $user->affiliation->isEmpty())
        <span class="masthead-user-affiliation"><x-text :value="$user->affiliation" /></span>
    @endif
</div>
