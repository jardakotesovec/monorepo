<?php

namespace GoogleAnalytics;

use App\Fields\Field;
use App\Models\Journal;
use App\Plugins\Plugin;
use App\Support\CurrentJournal;

/**
 * Counts readers with Google Analytics. Nothing is loaded from Google before
 * there is a measurement ID and, unless the journal decides otherwise, before
 * the reader agrees. The rest is in dist/site.js.
 */
final class GoogleAnalyticsPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.generic.googleAnalytics.manager.settings';

        return [
            Field::string('google_analytics_site_id')->rules('max:50', 'regex:/^[A-Za-z]{1,5}-[A-Za-z0-9-]+$/')
                ->label('plugins.generic.googleAnalytics.id')->description('plugins.generic.googleAnalytics.id.description'),
            Field::string('consent')->options(['ask' => "$form.consent.ask", 'none' => "$form.consent.none"])->default('ask')
                ->label("$form.consent")->description("$form.consent.description"),
        ];
    }

    public function boot(): void
    {
        foreach (['site.footer', 'galley.footer'] as $slot) {
            $this->fill($slot, 'google-analytics::analytics', $this->analytics(...));
        }
    }

    /** @return array<string, mixed>|null */
    private function analytics(): ?array
    {
        $journal = $this->app->make(CurrentJournal::class)->get();
        $id = $this->setting('google_analytics_site_id');

        return $journal instanceof Journal && filled($id)
            ? ['id' => $id, 'asks' => $this->setting('consent') === 'ask', 'journal' => $journal]
            : null;
    }
}
