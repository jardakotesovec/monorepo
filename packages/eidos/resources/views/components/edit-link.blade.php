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
    /** Of JournalPolicy, what the settings need. */
    'ability' => 'manageSettings',
])
@php($context = app(Pkp\Core\Support\CurrentContext::class)->get())

@if ($context && Gate::allows($ability, $context))
    <p {{ $attributes->class('edit-link') }}>
        <a class="link" href="{{ url("$context->path/management/settings/$to") }}">
            <span aria-hidden="true">{{ __('common.edit') }}</span>
            <span class="sr-only">{{ __('common.editItem', ['name' => $name]) }}</span>
        </a>
    </p>
@endif
