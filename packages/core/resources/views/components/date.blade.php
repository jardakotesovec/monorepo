{{-- A date as the journal writes it: <x-date :value="$issue->date_published" />, with `short` for the short format. --}}
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['value', 'short' => false])
@if ($value !== null)<time datetime="{{ $value->toDateString() }}" {{ $attributes }}>{{ $short ? Dates::short($value, app(CurrentContext::class)->get()) : Dates::long($value, app(CurrentContext::class)->get()) }}</time>@endif
