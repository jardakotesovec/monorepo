<?php

namespace App\Counter;

use App\Enums\PublicationStatus;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Site;
use App\Models\Submission;
use Carbon\CarbonImmutable;

/** Who reports: the journal, or the site if it calls itself a platform. And who is asked about. */
final readonly class Platform
{
    public string $name;

    public string $id;

    public function __construct(public Journal $journal)
    {
        $site = Site::current();
        $isSite = $site->is_site_sushi_platform && filled($site->sushi_platform_id);

        $this->id = $isSite ? $site->sushi_platform_id : $journal->path;
        $this->name = (string) (($isSite ? $site->title->best($site->primary_locale) : null) ?? $journal->name->best($journal->primary_locale));
    }

    /**
     * An institution of the journal, or null for "The World", which is number 0.
     *
     * @throws CounterException
     */
    public function customer(mixed $id): ?Institution
    {
        if ($id === null || $id === '') {
            throw self::insufficient('sushi.exception.1030.missing', 'customer_id');
        }

        if ($id === '0') {
            return null;
        }

        return (is_string($id) && ctype_digit($id) && strlen($id) < 18 ? $this->journal->institutions()->find((int) $id) : null)
            ?? throw self::insufficient('sushi.exception.1030.invalid', 'customer_id');
    }

    /** The month after the first article came out or this version of the standard began here, whichever is later. Null without an article. */
    public function firstDay(): ?CarbonImmutable
    {
        $published = Publication::query()->toBase()
            ->where('status', PublicationStatus::Published)
            ->whereIn('submission_id', Submission::query()->where('context_id', $this->journal->id)->select('submission_id'))
            ->min('date_published');

        return $published === null ? null : CarbonImmutable::parse(max(substr($published, 0, 10), (string) Site::current()->counterStart()))->startOfMonth()->addMonth();
    }

    /** The numbers of a month are there when it is over. */
    public static function lastDay(): CarbonImmutable
    {
        return CarbonImmutable::today()->startOfMonth()->subDay();
    }

    public static function insufficient(string $message, string ...$parameters): CounterException
    {
        return new CounterException(1030, 'Fatal', 'Insufficient Information to Process Request', __($message, ['params' => implode(', ', $parameters)]));
    }

    public function nameOf(?Institution $customer): string
    {
        return $customer === null ? 'The World' : (string) $customer->name->best();
    }

    /** @return list<array{Type: string, Value: string}> */
    public function idsOf(?Institution $customer): array
    {
        return $customer === null ? [] : [
            ...(filled($customer->ror) ? [['Type' => 'ROR', 'Value' => $customer->ror]] : []),
            $this->proprietary($customer->id),
        ];
    }

    /** @return array{Type: string, Value: string} */
    public function proprietary(int $id): array
    {
        return ['Type' => 'Proprietary', 'Value' => "$this->id:$id"];
    }
}
