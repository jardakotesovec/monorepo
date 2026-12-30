{{-- How often the files of a work were downloaded, month by month from the year in which it came out. usage-chart.js draws it. --}}
@props([
    /** @var array<string, int> by month, e.g. 2026-01 */
    'downloads',
    'since',
])
@php
    $names = explode(' ', __('plugins.themes.default.displayStats.monthInitials'));
    $months = collect($since->startOfYear()->monthsUntil(now()));
@endphp

<section class="item downloads_chart">
    <h2 class="label">{{ __('plugins.themes.default.displayStats.downloads') }}</h2>
    <div class="value">
        <canvas
            class="usageStatsGraph"
            data-type="{{ $theme->option('display_stats') }}"
            data-label="{{ __('common.allDownloads') }}"
            data-months="{{ $months->map(fn ($month) => $names[$month->month - 1].' '.$month->year)->toJson() }}"
            data-downloads="{{ $months->map(fn ($month) => $downloads[$month->format('Y-m')] ?? 0)->toJson() }}"
            data-all-time="{{ __('plugins.themes.default.displayStats.allTime') }}"
            data-last-year="{{ __('plugins.themes.default.displayStats.lastYear') }}"
        ></canvas>
        <div class="usageStatsUnavailable">{{ __('plugins.themes.default.displayStats.noStats') }}</div>
    </div>
</section>

@vite('packages/default-theme/resources/js/usage-chart.js', 'build-site')
