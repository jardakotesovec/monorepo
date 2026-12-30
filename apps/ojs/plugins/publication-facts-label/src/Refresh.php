<?php

namespace PublicationFacts;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Traits\Localizable;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;
use RuntimeException;

/**
 * Asks the indexes whether they know the journal, and PKP for the numbers of
 * comparable journals. For that PKP gets those of this journal, as before.
 *
 * It runs every day, so what cannot be reached today is not tried again at
 * once. Until then the last answer counts.
 */
final class Refresh implements ShouldBeUnique, ShouldQueue
{
    use Localizable, Queueable;

    private const string ADDRESS = 'https://pkp.sfu.ca/ojs/pflStatistics.json';

    public int $uniqueFor = 600;

    public int $timeout = 120;

    public function __construct(private readonly int $journalId) {}

    public function uniqueId(): string
    {
        return (string) $this->journalId;
    }

    public function handle(PluginManager $plugins): void
    {
        if (config('pkp.sandbox')) {
            return;
        }

        $journal = Journal::findOrFail($this->journalId);
        // What a manager reads in the settings is written here.
        $this->withLocale($journal->primary_locale, fn () => $this->refresh($journal, $plugins));
    }

    private function refresh(Journal $journal, PluginManager $plugins): void
    {
        $settings = $plugins->settings('publication-facts-label', $journal);
        [$missing, $messages] = $this->askIndexes($journal, $settings);

        try {
            $others = $this->otherJournals($journal, $settings, $plugins->find('publication-facts-label'));
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            $this->log($exception);
            $messages[] = __('plugins.generic.pfl.lastCheck.noComparison');
        }

        $settings->update([
            'missing_indexes' => $missing,
            ...(isset($others) ? ['other_journals' => $others] : []),
            'last_check' => implode("\n", [now()->isoFormat('LLL'), ...$messages ?: [__('plugins.generic.pfl.lastCheck.good')]]),
        ]);
    }

    /** @return array{list<string>, list<string>} those that do not know the journal, and what to tell the manager */
    private function askIndexes(Journal $journal, PluginSettings $settings): array
    {
        $missing = [];
        $messages = [];

        foreach (Index::cases() as $index) {
            if (! $settings->get($index->setting())) {
                continue;
            }

            try {
                $isKnown = filled($journal->online_issn) && $index->knows($journal->online_issn);
                $message = $isKnown ? null : __("plugins.generic.pflPlugin.settings.indexes.automatic.$index->value.validationFailed");
            } catch (ConnectionException|RequestException|RuntimeException $exception) {
                $this->log($exception);
                $isKnown = ! in_array($index->value, $settings->get('missing_indexes'), true);
                $message = __('plugins.generic.pfl.lastCheck.noAnswer', ['index' => $index->title()]);
            }

            $missing = [...$missing, ...($isKnown ? [] : [$index->value])];
            $messages = [...$messages, ...($message === null ? [] : [$message])];
        }

        return [$missing, $messages];
    }

    /** @return array<string, string> */
    private function otherJournals(Journal $journal, PluginSettings $settings, Manifest $plugin): array
    {
        $facts = new JournalFacts($journal, $settings->get('start_date'));
        $answer = Http::connectTimeout(5)->timeout(20)->acceptJson()->get(self::ADDRESS, [
            'version' => $plugin->version,
            'platform' => 'ojs',
            'journalUrl' => URL::forAnyLanguage(fn () => url("$journal->path/index")),
            'pflNumAcceptedClass' => $facts->published(),
            'pflReviewerCountClass' => $facts->reviewers(),
            'pflCompetingInterestsClass' => $facts->withCompetingInterests(),
            'pflDataAvailabilityClass' => 'N/A',
            'pflNumHaveFundersClass' => $facts->withFunders(),
            'pflDaysToPublicationClass' => $facts->daysToPublication(),
            'reviewableSubmissionsCount' => $facts->submitted(),
            'issn' => $journal->online_issn ?: $journal->print_issn,
        ])->throw()->json();

        $numbers = collect([
            'reviewers' => 'pflReviewerCountClass',
            'dataAvailability' => 'pflDataAvailabilityPercentClass',
            'externalFunding' => 'pflNumHaveFundersClass',
            'competingInterests' => 'pflCompetingInterestsPercentClass',
            'acceptance' => 'pflNumAcceptedClass',
            'days' => 'pflDaysToPublicationClass',
        ])->map(fn (string $name) => $answer[$name] ?? null)->filter(fn (mixed $number) => is_numeric($number))->map(strval(...))->all();

        return $numbers !== [] ? $numbers : throw new RuntimeException('PKP has answered without numbers.');
    }

    private function log(ConnectionException|RequestException|RuntimeException $exception): void
    {
        Log::warning('Publication facts: '.$exception->getMessage(), ['journal' => $this->journalId]);
    }
}
