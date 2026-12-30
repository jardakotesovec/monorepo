@use('Pkp\Core\Localization\Languages')
{{--
A full text of a preprint. The page behind the link shows it, saves it, or leads to the other site that has it.

    <x-galley-link :$galley />
--}}
@props([
    /** @var Pkp\Galleys\Galley */
    'galley',
    /** Data sets and the like look less important */
    'supplementary' => false,
])

<a href="{{ $galley->url() }}" {{ $attributes->class([$supplementary ? 'obj_galley_link_supplementary' : 'obj_galley_link', $galley->mimetype() === 'application/pdf' ? 'pdf' : 'file']) }}>
    {{ Languages::label((string) $galley->label, $galley->locale) }}
</a>
