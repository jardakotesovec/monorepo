{{-- A date as the journal writes it. Only the text, as in 3.6: <x-date :value="$issue->date_published" short />. --}}
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['value', 'short' => false])
@if ($value !== null){{ $short ? Dates::short($value, app(CurrentContext::class)->get()) : Dates::long($value, app(CurrentContext::class)->get()) }}@endif
