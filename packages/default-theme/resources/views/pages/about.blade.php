<x-layout.basic :$head :title="__('about.aboutContext')" class="page_about">
    <x-edit-link to="context#masthead" :name="__('about.aboutContext')" />
    <x-html :value="$context->about" trusted />
</x-layout.basic>
