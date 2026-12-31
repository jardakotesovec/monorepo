@use('Pkp\Core\Enums\UpdateType')
{{-- What this version corrects, or that the work was retracted. That is said also if the editor wrote nothing about it. --}}
@props([
    /** @var Pkp\Core\Models\Publication */
    'publication',
])
@php($type = $publication->update_type === UpdateType::NewVersion ? null : $publication->update_type)

@if ($type || ! $publication->summary_of_changes->isEmpty())
    <section class="item abstract amendment">
        <h2 class="label">{{ $type ? __('semicolon', ['label' => __('submission.files.amendmentNotice')]).$type->label() : __('submission.files.amendmentNotice') }}</h2>
        @if (! $publication->summary_of_changes->isEmpty())
            <x-html :value="$publication->summary_of_changes" />
        @endif
    </section>
@endif
