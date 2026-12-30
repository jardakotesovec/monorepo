<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\DoiUpkeep;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\CurrentContext;

/**
 * What is published keeps the name that the context had on that day, see ContextIdentity. This writes it anew, for what was
 * published before version 3.6, which kept nothing, or if the name was wrong.
 */
final class RewriteIdentity extends ApplicationCommand
{
    protected $signature = 'app:identity
        {context : The path of the context in its addresses}
        {--publication=* : Number of a version}
        {--submission=* : Number of a submission, for all of its published versions}
        {--year=* : Published in this year, or in these: 2010-2019}
        {--all : Everything that is published}
        {--set=* : Another value than the present one, e.g. publisher="Moss & Sons" or contextName.en="The Old Name". Nothing after the "=" clears it}
        {--force : Do not ask}';

    protected $description = 'Write the present name and publisher of a context to what is published, or those that it had in some years';

    /** @var array<string, Field> by their names in the database */
    private array $fields;

    /** @var array<string, string|array<string, string>> by field, and by language if it has them */
    private array $given = [];

    public function handle(ContextIdentity $identity, DoiUpkeep $dois, CurrentContext $current): int
    {
        $this->fields = array_intersect_key(array_column(Publication::fieldDefinitions(), null, 'storageName'), array_flip(ContextIdentity::FIELDS));

        if ((int) $this->option('all') + count(array_filter([$this->option('publication'), $this->option('submission'), $this->option('year')])) !== 1) {
            return $this->refuse('Say what to change, with one of --publication, --submission, --year and --all.');
        }

        if (! $context = Context::query()->where('path', $this->argument('context'))->first()) {
            return $this->refuse("There is nothing with the path [{$this->argument('context')}].");
        }

        if ($problem = $this->findProblemWithChoice() ?? $this->readValues()) {
            return $this->refuse($problem);
        }

        $example = new Publication;
        $this->give($example, $context, $identity);

        if (blank($example->getAttribute($this->fields['contextName']->name)->in((string) $example->getAttribute($this->fields['contextPrimaryLocale']->name)))) {
            return $this->refuse('There has to be a name in the main language.');
        }

        if (array_all($this->published($context), fn (Builder $query) => $query->doesntExist())) {
            return $this->refuse('Nothing of this is published here.');
        }

        $this->show($example);

        if (! $this->option('force') && ! $this->confirm('This changes what is published. Do you have a backup?')) {
            $this->components->warn('Nothing was changed. Without a terminal, --force says that there is a backup.');

            return self::FAILURE;
        }

        // Plugins of the context hear of it.
        [$changed, $same] = $current->run($context, fn () => $this->rewrite($context, $identity, $dois));
        $this->components->info("$changed changed, $same were like this already.");

        return self::SUCCESS;
    }

    /** @return array{int, int} how many were changed, and how many were not */
    private function rewrite(Context $context, ContextIdentity $identity, DoiUpkeep $dois): array
    {
        $changed = 0;
        $same = 0;

        foreach ($this->published($context) as $items) {
            foreach ($items->lazyById(200) as $item) {
                $this->give($item, $context, $identity);

                if (! $item->isDirty()) {
                    $same++;

                    continue;
                }

                $item->save();
                $changed++;
                // Agencies that know it need to hear of it.
                $item instanceof Publication ? PublicationChanged::dispatch($item, null) : $dois->outdate([$item->getAttribute('doi_id')]);
            }
        }

        return [$changed, $same];
    }

    private function give(Model $published, Context $context, ContextIdentity $identity): void
    {
        $identity->replace($published, $context);

        foreach ($this->given as $name => $value) {
            $published->setAttribute($name, is_array($value) ? $published->getAttribute($name)->with($value)->all() : $value);
        }
    }

    /** @return list<Builder<covariant Model>> */
    private function published(Context $context): array
    {
        $publications = Publication::query()->with('submission.context')->where('status', PublicationStatus::Published)
            ->whereIn('submission_id', $context->submissions()->getQuery()->select('submission_id'));

        if ($numbers = $this->option('publication')) {
            return [$publications->whereKey($numbers)];
        }

        if ($numbers = $this->option('submission')) {
            return [$publications->whereIn('submission_id', $numbers)];
        }

        // Such as whole issues: what is published by itself and says by whom.
        $others = array_filter(
            array_map(fn (string $type) => IdentifiedKind::named($type, $context)->items, DoiSettings::typesBesideWorks()),
            fn (Builder $items) => in_array('contextName', array_column(app(FieldRegistry::class)->for($items->getModel()::class), 'storageName'), true),
        );
        $queries = [...array_map(fn (Builder $items) => $items->where('published', true), $others), $publications];

        foreach ($this->option('all') ? [] : $queries as $query) {
            $query->where(function (Builder $query) {
                foreach ($this->option('year') as $years) {
                    [$first, $last] = [...explode('-', $years), $years];
                    $query->orWhere(fn (Builder $query) => $query->whereYear('date_published', '>=', $first)->whereYear('date_published', '<=', $last));
                }
            });
        }

        return $queries;
    }

    private function readValues(): ?string
    {
        $this->given = [];
        foreach ($this->option('set') as $set) {
            [$key, $value] = [...explode('=', $set, 2), null];
            [$name, $locale] = [...explode('.', $key, 2), null];
            $field = $this->fields[$name] ?? null;

            if ($field === null || $value === null || $field->localized !== ($locale !== null)) {
                return "What does [$set] mean? There are ".implode(', ', array_keys($this->fields)).'. Names have a language: contextName.en=…';
            }

            if ($locale !== null && ! Languages::exists($locale)) {
                return "[$locale] is no language.";
            }

            $value = $value === '' ? null : $value;

            if ($locale === null && $error = validator([$field->jsonName() => $value], $field->validationRules([]))->errors()->first()) {
                return "[$set]: $error";
            }

            $locale === null ? $this->given[$field->name] = $value : $this->given[$field->name][$locale] = $value;
        }

        return null;
    }

    private function findProblemWithChoice(): ?string
    {
        $noNumber = array_find([...$this->option('publication'), ...$this->option('submission')], fn (string $number) => ! ctype_digit($number));
        $noYear = array_find($this->option('year'), fn (string $years) => preg_match('/^\d{4}(-\d{4})?$/D', $years) !== 1);

        return match (true) {
            $noNumber !== null => "[$noNumber] is no number.",
            $noYear !== null => "[$noYear] is no year. Write 2019, or 2010-2019.",
            default => null,
        };
    }

    private function show(Publication $example): void
    {
        foreach ($this->fields as $name => $field) {
            $value = $example->getAttribute($field->name);
            $values = $field->localized ? $value->all() : ['' => $value];

            foreach ($values === [] ? ['' => null] : $values as $locale => $value) {
                $this->components->twoColumnDetail(rtrim("$name.$locale", '.'), blank($value) ? '-' : (string) $value);
            }
        }
    }

    private function refuse(string $problem): int
    {
        $this->components->error($problem);

        return self::INVALID;
    }
}
