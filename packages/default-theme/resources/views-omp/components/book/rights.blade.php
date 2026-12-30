{{-- Who has the copyright of the book, and what the licence of it or of the chapter allows. --}}
@use('Pkp\Core\Website\License')
@props([
    'publication',
    /** Address of the licence */
    'license',
    /** What the press says beside every licence, only at a book */
    'terms' => null,
])
@php($license = filled($license) ? new License($license) : null)

@if (filled($publication->copyright_year) && ! $publication->copyright_holder->isEmpty())
    <div class="item copyright">{{ __('submission.copyrightStatement', ['copyrightYear' => $publication->copyright_year, 'copyrightHolder' => $publication->copyright_holder]) }}</div>
@endif
@if ($license || ($terms !== null && ! $terms->isEmpty()))
    <div class="item license">
        <h2 class="label">{{ __('submission.license') }}</h2>
        @if ($license?->statement())
            <a href="{{ $license->url }}" rel="license"><img src="{{ Vite::asset("packages/default-theme/resources/images/licenses/{$license->badge()}.png", 'build-site') }}" alt="{{ $license->mark() }}"></a>
            <x-html :value="$license->statement()" />
        @elseif ($license)
            <a href="{{ $license->url }}">{{ __('submission.license') }}</a>
        @endif
        <x-html :value="$terms" trusted />
    </div>
@endif
