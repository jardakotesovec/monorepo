{{--
Leads who may change a text to the settings that have it. Shows nothing to others.

<x-edit-link to="context#contact" :name="__('about.contact')" />
--}}
@use('Illuminate\Support\Facades\Gate')
@props([
    /** The page of the settings and its tab. */
    'to',
    /** What is edited, for screen readers. */
    'name',
    /** What the settings need. */
    'ability' => 'manageSettings',
])
@php($context = app(Pkp\Core\Support\CurrentContext::class)->get())

@if ($context && Gate::allows($ability, $context))
    <a href="{{ url("$context->path/management/settings/$to") }}" class="cmp_edit_link">
        {{ __('common.edit') }}
        <span class="pkp_screen_reader">{{ __('help.goToEditPage', ['sectionTitle' => $name]) }}</span>
    </a>
@endif
