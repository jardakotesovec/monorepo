<?php

namespace App\Server;

use App\Access\Posting;
use App\Extensions\Contracts\ScreeningRule;
use Illuminate\Support\Arr;
use Pkp\Core\Context\CommonSettings;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Models\Context as Server;

/** What the settings of a preprint server have besides those that all applications share. Nobody reviews or pays here. */
final readonly class SettingsOfServers implements SettingsGroups
{
    public function __construct(private Posting $posting) {}

    public function fields(): array
    {
        return array_merge_recursive(Arr::except(CommonSettings::fields(), ['review', 'payments']), [
            'masthead' => ['abbreviation', 'sponsoring_organization'],
            'posting' => ['authors_can_post', 'posted_acknowledgement'],
            'access' => ['publishing_mode', 'enable_oai'],
        ]);
    }

    public function choices(string $group, Server $server): array
    {
        return match ($group) {
            'posting' => [
                // What plugins ask of authors who post by themselves.
                'screeningRules' => array_map(
                    fn (ScreeningRule $rule) => ['title' => $rule->title(), 'description' => $rule->description()],
                    $this->posting->rules(),
                ),
            ],
            default => [],
        };
    }
}
