@php($title = $contents['issue']->identification())
<x-layout.basic :$head :$title class="page_issue">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :current="$title" :parents="[url($contents['issue']->context->path.'/issue/archive') => __('navigation.archives')]" />
    </x-slot>
    <x-issue-toc :data="$contents" />
</x-layout.basic>
