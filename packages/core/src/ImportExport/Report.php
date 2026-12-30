<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Support\Str;
use JsonSerializable;

/**
 * What came in or went out, and what went wrong and where. For the person who
 * started it: whole sentences in their language, with the names they know from
 * the file.
 */
final class Report implements JsonSerializable
{
    /** Nobody reads more, and it has to fit into the database. The rest is counted. */
    private const int LIMIT = 500;

    /** @var list<array{level: string, text: string, place: string|null}> */
    private array $messages = [];

    /** @var array{error: int, warning: int} */
    private array $counts = ['error' => 0, 'warning' => 0];

    /** @var list<array{level: string, text: string, place: string|null}> those that are only true if the run ends well */
    private array $ifDone = [];

    /** @var array<string, int> how many of each kind */
    private array $kinds = [];

    /** @var list<array{kind: string, title: string, id: int|null}> */
    private array $items = [];

    /**
     * Something that makes the whole run fail, although it goes on to find the rest.
     *
     * @param  string|null  $place  where in the file, or which article, e.g. 'Article "On moss"'
     */
    public function error(string $message, ?string $place = null): void
    {
        $this->add('error', $message, $place);
    }

    /** Something that was left out or changed, and people have to look at. */
    public function warning(string $message, ?string $place = null): void
    {
        $this->add('warning', $message, $place);
    }

    /** A warning about something that was done, e.g. added. It is forgotten if the whole run fails and it was not done after all. */
    public function warnIfDone(string $message, ?string $place = null): void
    {
        $this->add('warning', $message, $place);
        $this->ifDone[] = self::message('warning', $message, $place);
    }

    /**
     * Something was imported or exported.
     *
     * @param  string  $kind  heading for all of this kind, e.g. "Submissions"
     */
    public function item(string $kind, string $title, ?int $id = null): void
    {
        $this->kinds[$kind] = ($this->kinds[$kind] ?? 0) + 1;

        if (count($this->items) < self::LIMIT) {
            $this->items[] = ['kind' => $kind, 'title' => Str::limit($title, 300), 'id' => $id];
        }
    }

    public function hasErrors(): bool
    {
        return $this->counts['error'] > 0;
    }

    /** Nothing of it came in after all. */
    public function forgetItems(): void
    {
        $this->kinds = [];
        $this->items = [];
        $isTrue = fn (array $message) => ! in_array($message, $this->ifDone, true);
        $this->counts['warning'] -= count(array_unique($this->ifDone, SORT_REGULAR));
        $this->messages = array_values(array_filter($this->messages, $isTrue));
        $this->ifDone = [];
    }

    /** @return list<array{level: string, text: string, place: string|null}> */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return array{error: int, warning: int} */
    public function counts(): array
    {
        return $this->counts;
    }

    /** @return list<array{kind: string, title: string, id: int|null}> */
    public function items(): array
    {
        return $this->items;
    }

    /** @return array<string, int> */
    public function kinds(): array
    {
        return $this->kinds;
    }

    /** @param array<string, mixed> $stored */
    public static function fromArray(array $stored): self
    {
        $report = new self;
        $report->messages = $stored['messages'] ?? [];
        $report->counts = [...$report->counts, ...$stored['counts'] ?? []];
        $report->kinds = $stored['kinds'] ?? [];
        $report->items = $stored['items'] ?? [];

        return $report;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['messages' => $this->messages, 'counts' => $this->counts, 'kinds' => $this->kinds, 'items' => $this->items];
    }

    /** @return array{level: string, text: string, place: string|null} */
    private static function message(string $level, string $text, ?string $place): array
    {
        return ['level' => $level, 'text' => Str::limit($text, 1000), 'place' => $place === null ? null : Str::limit($place, 300)];
    }

    /** Errors come first if there are too many messages. */
    private function add(string $level, string $text, ?string $place): void
    {
        $message = self::message($level, $text, $place);

        // Two versions of an article often have the same problem.
        if (in_array($message, $this->messages, true)) {
            return;
        }

        $this->counts[$level]++;

        if (count($this->messages) >= self::LIMIT) {
            $last = $level === 'error' ? array_find_key(array_reverse($this->messages, true), fn (array $other) => $other['level'] === 'warning') : null;

            if ($last === null) {
                return;
            }

            array_splice($this->messages, $last, 1);
        }

        $this->messages[] = $message;
    }
}
