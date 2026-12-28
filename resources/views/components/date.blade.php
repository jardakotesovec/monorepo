{{-- A date as the journal writes it: <x-date :value="$issue->date_published" />, with `short` for the short format. --}}
@use('App\Localization\Dates')
@use('App\Support\CurrentJournal')
@props(['value', 'short' => false])
@if ($value !== null)<time datetime="{{ $value->toDateString() }}" {{ $attributes }}>{{ $short ? Dates::short($value, app(CurrentJournal::class)->get()) : Dates::long($value, app(CurrentJournal::class)->get()) }}</time>@endif
