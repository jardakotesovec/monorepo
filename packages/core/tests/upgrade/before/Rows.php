<?php

namespace Pkp\Core\Tests\Upgrade\Before;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/** Writes rows with their settings, in the way of the tables of 3.6. */
final readonly class Rows
{
    /** Of the only journal, press or server in the datasets. */
    public const int CONTEXT = 1;

    public const int PUBLISHED = 3;

    public const int SCHEDULED = 5;

    /** The keys of the tables whose settings are written, and of those that have a type for each setting. */
    private const array KEYS = [
        'announcement_settings' => 'announcement_id',
        'announcement_type_settings' => 'type_id',
        'author_affiliation_settings' => 'author_affiliation_id',
        'author_settings' => 'author_id',
        'category_settings' => 'category_id',
        'controlled_vocab_entry_settings' => 'controlled_vocab_entry_id',
        'funder_settings' => 'funder_id',
        'highlight_settings' => 'highlight_id',
        'institution_settings' => 'institution_id',
        'issue_settings' => 'issue_id',
        'journal_settings' => 'journal_id',
        'navigation_menu_item_settings' => 'navigation_menu_item_id',
        'press_settings' => 'press_id',
        'publication_format_settings' => 'publication_format_id',
        'publication_galley_settings' => 'galley_id',
        'publication_settings' => 'publication_id',
        'section_settings' => 'section_id',
        'series_settings' => 'series_id',
        'server_settings' => 'server_id',
        'submission_chapter_settings' => 'chapter_id',
        'submission_file_settings' => 'submission_file_id',
        'submission_settings' => 'submission_id',
        'subscription_type_settings' => 'type_id',
        'user_group_settings' => 'user_group_id',
        'user_settings' => 'user_id',
    ];

    private const array TYPED = ['announcement_type_settings', 'navigation_menu_item_settings', 'publication_format_settings', 'submission_chapter_settings', 'subscription_type_settings'];

    /**
     * @param  'ojs'|'omp'|'ops'  $application
     * @param  int  $id  of the journal, press or server that gets the rows
     */
    public function __construct(private Connection $database, public string $application, public int $id = self::CONTEXT) {}

    /** The same for another journal, press or server. */
    public function of(int $context): self
    {
        return new self($this->database, $this->application, $context);
    }

    /** The number that 3.6 gives to a journal, press or server. */
    public function contextType(): int
    {
        return $this->application === 'omp' ? 0x0000200 : 0x0000100;
    }

    public function table(string $name): Builder
    {
        return $this->database->table($name);
    }

    /** @param array<string, mixed> $row */
    public function insert(string $table, string $key, array $row): int
    {
        return $this->table($table)->insertGetId($row, $key);
    }

    /**
     * Writes settings, over those that are there. A value that is a list by language is written as
     * ['en' => …, 'fr_CA' => …], any other array as JSON.
     *
     * @param  array<string, mixed>  $settings
     */
    public function settings(string $table, int $id, array $settings): void
    {
        foreach ($settings as $name => $value) {
            $values = is_array($value) && array_intersect(['en', 'fr_CA', 'ar'], array_keys($value)) !== [] ? $value : ['' => $value];

            foreach ($values as $locale => $text) {
                $this->table($table)->where([self::KEYS[$table] => $id, 'setting_name' => $name])
                    ->where(fn (Builder $query) => $query->where('locale', $locale)->when($locale === '', fn (Builder $query) => $query->orWhereNull('locale')))
                    ->delete();
                $this->table($table)->insert([
                    self::KEYS[$table] => $id,
                    'locale' => $locale,
                    'setting_name' => $name,
                    'setting_value' => is_array($text) ? json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : $text,
                    ...(in_array($table, self::TYPED, true) ? ['setting_type' => 'string'] : []),
                ]);
            }
        }
    }

    /** @param array<string, mixed> $settings of the journal, press or server */
    public function context(array $settings): void
    {
        $this->settings(['ojs' => 'journal_settings', 'omp' => 'press_settings', 'ops' => 'server_settings'][$this->application], $this->id, $settings);
    }

    /** @param array<string, string|int|array<mixed>> $settings */
    public function plugin(string $name, array $settings): void
    {
        foreach ($settings as $setting => $value) {
            $this->table('plugin_settings')->updateOrInsert(
                ['plugin_name' => $name, 'context_id' => $this->id, 'setting_name' => $setting],
                is_array($value)
                    ? ['setting_value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'setting_type' => 'object']
                    : ['setting_value' => $value, 'setting_type' => is_int($value) ? 'bool' : 'string'],
            );
        }
    }

    /** A DOI for a row that can have one. Status 3 is registered, 1 is not. */
    public function doi(string $table, string $key, int $id, string $suffix, int $status = 1): void
    {
        $doi = $this->insert('dois', 'doi_id', ['context_id' => self::CONTEXT, 'doi' => "10.1234/$suffix", 'status' => $status]);
        $this->table($table)->where($key, $id)->update(['doi_id' => $doi]);
    }

    /**
     * Keywords, subjects and others of a version.
     *
     * @param  array<string, list<string>>  $words  by language
     */
    public function vocabulary(string $symbolic, int $publication, array $words): void
    {
        $vocabulary = ['symbolic' => $symbolic, 'assoc_type' => 0x010000C, 'assoc_id' => $publication];
        $id = $this->table('controlled_vocabs')->where($vocabulary)->value('controlled_vocab_id')
            ?? $this->insert('controlled_vocabs', 'controlled_vocab_id', $vocabulary);

        foreach ($words as $locale => $entries) {
            foreach ($entries as $place => $word) {
                $entry = $this->insert('controlled_vocab_entries', 'controlled_vocab_entry_id', ['controlled_vocab_id' => $id, 'seq' => $place + 1]);
                $this->settings('controlled_vocab_entry_settings', $entry, ['name' => [$locale => $word]]);
            }
        }
    }

    /**
     * Copies a row with its settings, for example into the next version.
     *
     * @param  array<string, mixed>  $changes
     */
    public function copy(string $table, string $key, int $id, array $changes, ?string $settings = null): int
    {
        $copy = $this->insert($table, $key, [...array_diff_key((array) $this->table($table)->where($key, $id)->first(), [$key => true]), ...$changes]);

        foreach ($settings === null ? [] : $this->table($settings)->where($key, $id)->orderBy('setting_name')->orderBy('locale')->get(['locale', 'setting_name', 'setting_value']) as $row) {
            $this->settings($settings, $copy, [$row->setting_name => $row->locale ? [$row->locale => $row->setting_value] : $row->setting_value]);
        }

        return $copy;
    }

    /** Puts a picture into the public directory. */
    public function picture(string $name, int $width, int $height): void
    {
        $file = getenv('PUBLIC_FILES_DIR').'/'.$this->directory()."/$name";
        is_dir(dirname($file)) || mkdir(dirname($file), recursive: true);
        $picture = imagecreatetruecolor($width, $height);
        imagefill($picture, 0, 0, (int) imagecolorallocate($picture, 30, 98, 146));
        imagestring($picture, 5, 10, 10, basename($name), (int) imagecolorallocate($picture, 255, 255, 255));
        imagepng($picture, $file);
    }

    /** Where 3.6 keeps what belongs to this journal, press or server, below the public files as well as the others. */
    public function directory(): string
    {
        return ['ojs' => 'journals', 'omp' => 'presses', 'ops' => 'contexts'][$this->application].'/'.$this->id;
    }

    /**
     * What readers have opened in October and November 2026: the numbers for each day, by place, and for COUNTER.
     *
     * @param  list<array{submission: int, representation: int, file: int, chapter?: int}>  $works
     * @param  list<string>  $investigations  the columns for COUNTER that count every use
     * @param  list<string>  $requests  those that count only files
     */
    public function usage(array $works, array $investigations, array $requests): void
    {
        $institution = $this->insert('institutions', 'institution_id', ['context_id' => $this->id, 'ror' => 'https://ror.org/0213rcc28']);
        $this->settings('institution_settings', $institution, ['name' => ['en' => 'Simon Fraser University']]);
        $this->table('institution_ip')->insert(['institution_id' => $institution, 'ip_string' => '142.58.*.*', 'ip_start' => ip2long('142.58.0.0'), 'ip_end' => ip2long('142.58.255.255')]);

        foreach (['2026-10', '2026-11'] as $month) {
            foreach ($works as $number => $work) {
                $ids = ['context_id' => $this->id, 'submission_id' => $work['submission']];
                $total = ['views' => 0, 'files' => 0];

                foreach ([3, 17] as $day) {
                    $date = sprintf('%s-%02d', $month, $day);
                    $of = ['load_id' => 'usage_events_'.str_replace('-', '', $date).'.log', ...$ids, 'date' => $date];
                    $views = 2 * $number + $day;
                    $files = $number + 2;
                    $total = ['views' => $total['views'] + $views, 'files' => $total['files'] + $files];

                    $this->table('metrics_submission')->insert([...$of, 'assoc_type' => 0x0100009, 'metric' => $views]);
                    $this->table('metrics_submission')->insert([...$of, 'assoc_type' => 0x0000203, 'metric' => $files, 'file_type' => 2,
                        'representation_id' => $work['representation'], 'submission_file_id' => $work['file'],
                        ...(isset($work['chapter']) ? ['chapter_id' => $work['chapter']] : [])]);
                    $place = ['country' => 'CA', 'region' => 'BC', 'city' => 'Burnaby', 'metric' => $views + $files, 'metric_unique' => $files + 1];
                    $this->table('metrics_submission_geo_daily')->insert([...$of, ...$place]);
                    $counter = $this->counter($investigations, $requests, $views, $files);
                    $this->table('metrics_counter_submission_daily')->insert([...$of, ...$counter]);
                    $this->table('metrics_counter_submission_institution_daily')->insert([...$of, 'institution_id' => $institution, ...$counter]);
                }

                $of = [...$ids, 'month' => (int) str_replace('-', '', $month)];
                $this->table('metrics_submission_geo_monthly')->insert([...$of, 'country' => 'CA', 'region' => 'BC', 'city' => 'Burnaby',
                    'metric' => array_sum($total), 'metric_unique' => $total['files'] + 2]);
                $counter = $this->counter($investigations, $requests, $total['views'], $total['files']);
                $this->table('metrics_counter_submission_monthly')->insert([...$of, ...$counter]);
                $this->table('metrics_counter_submission_institution_monthly')->insert([...$of, 'institution_id' => $institution, ...$counter]);
            }

            $this->table('metrics_context')->insert(['load_id' => 'usage_events_'.str_replace('-', '', $month).'03.log', 'context_id' => $this->id, 'date' => "$month-03", 'metric' => 25]);
        }
    }

    /**
     * @param  list<string>  $investigations
     * @param  list<string>  $requests
     * @return array<string, int>
     */
    private function counter(array $investigations, array $requests, int $views, int $files): array
    {
        $numbers = [...array_fill_keys($investigations, $views + $files), ...array_fill_keys($requests, $files)];

        // Whoever comes twice counts once.
        foreach ($numbers as $column => $number) {
            $numbers[$column] = str_ends_with($column, '_unique') ? $number - 1 : $number;
        }

        return $numbers;
    }
}
