<x-layout.basic :$head :$title>
    @isset($editLink)
        <x-edit-link :to="$editLink" :name="__('manager.website.information')" />
    @endisset
    <div class="html-text"><x-html :value="$text" trusted /></div>
</x-layout.basic>
