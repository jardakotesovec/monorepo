@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['heading', 'usage', 'since'])

<x-metadata-blocks.default slug="metrics" :$heading :title="__('submission.metrics')">
    <div class="html-text">
        <x-html :value="__('plugins.themes.eidos.metricsText', [
            'views' => Number::format($usage->views),
            'downloads' => Number::format($usage->downloads),
            'date' => Dates::long($since, app(CurrentContext::class)->get()),
        ])" />
    </div>
</x-metadata-blocks.default>
