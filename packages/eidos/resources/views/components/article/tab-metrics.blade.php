@use('App\Website\UsageChart')
@use('Illuminate\Support\Number')
@props([
    /** @var App\Usage\ArticleUsageNumbers|null */
    'usage',
])

<div class="article-tab-metrics">
    @if ($usage === null || $usage->downloads === 0)
        <p>{{ __('plugins.themes.eidos.article.noDownloads') }}</p>
    @else
        @php($chart = UsageChart::of($usage))
        <h3 class="article-section-title">{{ __('common.allDownloads') }}</h3>
        {{-- The table below has the same for those who do not see it. --}}
        <div class="usage-chart" aria-hidden="true">
            <div class="usage-chart-scale">
                <span>{{ Number::format($chart->top) }}</span>
                <span>{{ Number::format($chart->top / 2) }}</span>
                <span>0</span>
            </div>
            <div class="usage-chart-bars" style="--bars: {{ count($chart->bars) }}">
                @foreach ($chart->bars as $bar)
                    <div class="usage-chart-column" style="--height: {{ $bar['height'] }}">
                        <div class="usage-chart-bar"></div>
                        <div class="usage-chart-tooltip"><strong>{{ Number::format($bar['value']) }}</strong> {{ $bar['name'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="usage-chart-period">
                @foreach (count($chart->bars) > 1 ? [$chart->bars[0], $chart->bars[count($chart->bars) - 1]] : $chart->bars as $bar)
                    <span>{{ $bar['name'] }}</span>
                @endforeach
            </div>
        </div>
        <details class="usage-chart-table">
            <summary class="link">{{ __('plugins.themes.eidos.article.downloadsAsTable') }}</summary>
            <table>
                <caption class="sr-only">{{ __('common.allDownloads') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('common.date') }}</th>
                        <th scope="col">{{ __('submission.downloads') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chart->bars as $bar)
                        <tr>
                            <th scope="row">{{ $bar['name'] }}</th>
                            <td>{{ Number::format($bar['value']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @endif
</div>
