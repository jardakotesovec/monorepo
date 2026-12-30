{{-- One person of the masthead, in a list. --}}
@props([
    /** @var Pkp\Core\Models\User */
    'user',
    /** @var iterable<Pkp\Core\Models\UserGroupMembership> in which the person had the role */
    'periods' => [],
])

@php
    $years = collect($periods)
        ->filter(fn ($period) => $period->date_start !== null || $period->date_end !== null)
        ->map(fn ($period) => trim(__('common.fromUntil', ['from' => $period->date_start?->year, 'until' => $period->hasEnded() ? $period->date_end?->year : ''])));
@endphp

<li>
    @if ($years->isNotEmpty())
        <span class="date_start"><x-html inline :value="$years->implode(__('common.commaListSeparator'))" /></span>
    @endif
    {{-- 3.6 has no space before the icon. --}}
    <span class="name">{{ $user->name() }}@if (filled($user->orcid) && $user->is_orcid_verified)<x-orcid-link :name="$user->name()" :orcid="$user->orcid" />@endif</span>
    @if (! $user->affiliation->isEmpty())
        <span class="affiliation"><x-text :value="$user->affiliation" /></span>
    @endif
</li>
