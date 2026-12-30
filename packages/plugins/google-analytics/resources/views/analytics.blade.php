{{-- dist/site.js reads this. Without a script nobody is counted, and nobody is asked. --}}
<div class="google-analytics" data-google-analytics="{{ $id }}" data-context="{{ $context->path }}" @if ($asks) data-asks @endif>
    @if ($asks)
        <section class="google-analytics-question" aria-labelledby="google-analytics-title" data-question popover="manual">
            <h2 class="google-analytics-title" id="google-analytics-title" tabindex="-1">{{ __('plugins.generic.googleAnalytics.question.title') }}</h2>
            <p>{{ __('plugins.generic.googleAnalytics.question', ['context' => $context->name]) }}</p>
            <div class="google-analytics-answers">
                <button type="button" class="google-analytics-button" data-answer="yes">{{ __('plugins.generic.googleAnalytics.question.yes') }}</button>
                <button type="button" class="google-analytics-button" data-answer="no">{{ __('plugins.generic.googleAnalytics.question.no') }}</button>
            </div>
        </section>
        <button type="button" class="google-analytics-change" data-change hidden>{{ __('plugins.generic.googleAnalytics.change') }}</button>
    @endif
</div>
