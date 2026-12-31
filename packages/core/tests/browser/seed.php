<?php

/*
| Two contexts, the first with somebody in each role and a work that is ready to go online, and an administrator of the site, in
| an empty database. Run it in the directory of an application. It prints what journey.mjs has to know.
*/

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Actions\Site\InstallSite;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

require getcwd().'/vendor/autoload.php';
(require getcwd().'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

$application = app(ApplicationDefinition::class);
app(InstallSite::class)->handle('en', ['fr_CA'], 'administrator', 'administrator@example.org', 'journey-1234');
$create = fn (string $path, string $name) => app(CreateContext::class)->handle([
    'path' => $path, 'name' => ['en' => $name], 'acronym' => ['en' => $name[0]], 'contact_name' => 'Office', 'contact_email' => 'office@example.org',
    'country' => 'CA', 'enabled' => true,
], null)->fresh();
$context = $create('moss', 'Moss');
// With a single one the site would have no pages of its own, and no settings for them.
$create('fern', 'Fern');
// Their pages are in the menu only then.
Site::current()->update(['enable_institution_usage_stats' => true]);
$context->update(['enable_announcements' => true, 'enable_public_comments' => true, 'enable_institution_usage_stats' => true, 'enable_enrollment_masthead' => true, 'enable_enrollment_masthead_reviewers' => true]);

// Their usernames are the names of the groups: manager, sectionEditor, author …
$groups = $context->userGroups()->get();
$username = fn (UserGroup $group): string => Str::afterLast($group->name_locale_key, '.');
foreach ($groups as $group) {
    User::factory()->create(['username' => $username($group), 'given_name' => ['en' => $username($group)], 'family_name' => ['en' => 'Moss'], 'password' => 'journey-1234'])
        ->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
}

$work = Submission::factory()->create(['context_id' => $context->id, 'stage_id' => WorkflowStage::Production])->fresh();
$work->currentPublication()->firstOrFail()->update(['title' => ['en' => 'On the growth of moss'], 'abstract' => ['en' => '<p>Moss is green.</p>']]);
Contributor::factory()->create(['publication_id' => $work->current_publication_id]);

if ($application->section()->isRequired) {
    DB::table('publications')->where('publication_id', $work->current_publication_id)->update([Section::keyName() => $context->sections()->firstOrFail()->id]);
}

// What the steps of only one application need besides
if (is_file($own = getcwd().'/tests/browser/seed.php')) {
    (require $own)($context);
}

echo json_encode([
    'api' => "/api/v2/{$application->context()->api}/$context->path",
    'context' => "/$context->path",
    'publicPage' => "/$context->path/{$application->workPath()}/$work->id",
    'submission' => $work->id,
    'publication' => $work->current_publication_id,
    'title' => 'On the growth of moss',
    // One for each kind of menu, after the one of the manager
    'usernames' => $groups->unique(fn (UserGroup $group): string => $group->role_id->value.$group->permit_settings)->map($username)->slice(1)->values(),
]), "\n";
