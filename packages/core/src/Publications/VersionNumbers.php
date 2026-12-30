<?php

namespace Pkp\Core\Publications;

use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** Numbers of versions, e.g. "Version of Record 2.1". Each stage counts by itself. */
final readonly class VersionNumbers
{
    /**
     * The next free number.
     *
     * @param  Publication|null  $except  the version that is to be numbered again
     * @return array{version_stage: VersionStage, version_major: int, version_minor: int}
     */
    public function next(Submission $submission, VersionStage $stage, bool $isMinor, ?Publication $except = null): array
    {
        $latest = $submission->publications()->without('settingRows')
            ->where('version_stage', $stage)
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->orderByDesc('version_major')
            ->orderByDesc('version_minor')
            ->first();

        return [
            'version_stage' => $stage,
            ...match (true) {
                $latest === null => ['version_major' => 1, 'version_minor' => 0],
                $isMinor => ['version_major' => $latest->version_major, 'version_minor' => $latest->version_minor + 1],
                default => ['version_major' => $latest->version_major + 1, 'version_minor' => 0],
            },
        ];
    }

    /** Of a version that goes online and of which nobody has said what it is. Without saving it. */
    public function ensure(Publication $publication, Submission $submission): void
    {
        if ($publication->version_stage === null) {
            $publication->fill($this->next($submission, VersionStage::final(), isMinor: false));
        }
    }

    /**
     * What a version can become, for the API. A small correction needs something to correct.
     *
     * @param  Publication|null  $except  the version that is to be numbered again
     * @return list<array{versionStage: string, isMinor: bool, versionMajor: int, versionMinor: int, label: string}>
     */
    public function choices(Submission $submission, ?Publication $except = null): array
    {
        $choices = [];

        foreach (ApplicationDefinition::current()->versionStages() as $stage) {
            $major = $this->next($submission, $stage, isMinor: false, except: $except);
            $minor = $this->next($submission, $stage, isMinor: true, except: $except);

            foreach ($major === $minor ? [$major] : [$major, $minor] as $isMinor => $number) {
                $choices[] = [
                    'versionStage' => Str::camel($stage->name),
                    'isMinor' => (bool) $isMinor,
                    'versionMajor' => $number['version_major'],
                    'versionMinor' => $number['version_minor'],
                    'label' => __('publication.versionStage.display', [
                        'stage' => $stage->label(),
                        'majorNumbering' => $number['version_major'],
                        'minorNumbering' => $number['version_minor'],
                    ]),
                ];
            }
        }

        return $choices;
    }
}
