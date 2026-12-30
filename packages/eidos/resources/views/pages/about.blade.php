<x-layout.basic :$head :title="__('about.aboutContext')">
    <x-edit-link to="context#masthead" :name="__('about.aboutContext')" />
    <div class="html-text"><x-html :value="$context->about" trusted /></div>
</x-layout.basic>
