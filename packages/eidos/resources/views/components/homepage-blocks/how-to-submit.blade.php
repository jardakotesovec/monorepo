@php($name = ['journalName' => e($journalName)])
<x-homepage-block name="how-to-submit">
    <x-notice>
        <x-slot:title>
            <h2><x-html :value="$theme->text('how_to_submit_title', $name)" inline /></h2>
        </x-slot>
        <div class="html-text"><x-html :value="$theme->text('how_to_submit_text', $name)" /></div>
        <x-slot:actions>
            <a class="button" href="{{ $url }}">{{ $theme->text('how_to_submit_action', ['journalName' => $journalName]) }}</a>
        </x-slot>
    </x-notice>
</x-homepage-block>
