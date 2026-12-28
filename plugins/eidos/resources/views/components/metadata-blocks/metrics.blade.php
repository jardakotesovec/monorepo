@use('App\Localization\Dates')
@use('App\Support\CurrentJournal')
@props(['heading', 'usage', 'since'])

<x-metadata-blocks.default slug="metrics" :$heading :title="__('plugins.themes.eidos.metrics')">
    <div class="html-text">
        <x-html :value="__('plugins.themes.eidos.metricsText', [
            'views' => Number::format($usage->views),
            'downloads' => Number::format($usage->downloads),
            'date' => Dates::long($since, app(CurrentJournal::class)->get()),
        ])" />
    </div>
</x-metadata-blocks.default>
