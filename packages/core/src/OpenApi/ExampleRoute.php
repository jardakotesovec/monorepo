<?php

namespace Pkp\Core\OpenApi;

use Closure;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Reports\Reports;
use Pkp\Core\Support\CurrentContext;
use ReflectionNamedType;

/**
 * Lets the rules of a request be asked for although nobody sent one.
 *
 * Rules depend on what is named in the address, most of all on the languages of
 * the context. The examples are new models that are not in the database, so the
 * document does not tell anything about the contexts of the installation.
 */
final class ExampleRoute
{
    /** The only language of the example. Document makes "any language" of it. "zxx" means that there is no language. */
    public const string LOCALE = 'zxx';

    public function __construct(private readonly CurrentContext $current, private readonly PluginManager $plugins, private readonly ApplicationDefinition $application) {}

    /**
     * What the class accepts at this address. If the rules depend on a word in the
     * address, such as a group of settings or a plugin, those of every such word.
     *
     * @param  class-string<FormRequest>  $class
     * @return array<string, mixed>
     */
    public function rules(string $class, string $method, Route $route): array
    {
        $rules = [];

        foreach ($this->words($route) as $words) {
            $request = new $class;
            $request->setMethod($method);
            $request->setUserResolver(fn () => (new User)->forceFill(['user_id' => 0]));
            $rules += $this->run($request, $route, $words, fn () => app()->call([$request, 'rules']));
        }

        return $rules;
    }

    /** @return non-empty-list<array<string, mixed>> parameters by name */
    private function words(Route $route): array
    {
        foreach ($route->signatureParameters() as $parameter) {
            $type = $parameter->getType();
            $class = $type instanceof ReflectionNamedType ? $type->getName() : '';
            $values = match (true) {
                ! in_array($parameter->getName(), $route->parameterNames(), true) => [],
                enum_exists($class) => $class::cases(),
                $class === Manifest::class => array_filter($this->plugins->all(), fn (Manifest $plugin) => $plugin->isTheme() || $plugin->siteWide === isset($route->wheres['site'])),
                $class === Report::class => app(Reports::class)->all(),
                $class === SettingsGroup::class => SettingsGroup::all(),
                $class === ImportExportTool::class => app(Tools::class)->all(),
                default => [],
            };

            if ($values !== []) {
                return array_map(fn (mixed $value) => [$parameter->getName() => $value], array_values($values));
            }
        }

        return [[]];
    }

    /**
     * @template T
     *
     * @param  array<string, mixed>  $words
     * @param  Closure(): T  $callback
     * @return T
     */
    private function run(Request $request, Route $route, array $words, Closure $callback): mixed
    {
        $context = $this->context();
        $site = $this->site();
        $submission = (new Submission)->forceFill(['submission_id' => 0, 'locale' => self::LOCALE, 'stage_id' => WorkflowStage::Submission])->setRelation('context', $context);
        $publication = (new Publication)->setRelation('submission', $submission);
        $submission->setRelation('publications', $publication->newCollection([$publication]));
        $example = clone $route;
        $example->bind(Request::create('/'));

        foreach ($route->parameterNames() as $name) {
            $example->setParameter($name, ['locale' => self::LOCALE, 'context' => $context, 'site' => $site][$name] ?? 'example');
        }
        foreach ($route->signatureParameters(['subClass' => UrlRoutable::class]) as $parameter) {
            $class = $parameter->getType()->getName();
            $example->setParameter($parameter->getName(), match ($class) {
                Context::class => $context,
                Submission::class => $submission,
                Publication::class => $publication,
                ReviewRound::class => (new ReviewRound)->forceFill(['stage_id' => WorkflowStage::Review]),
                $this->application->representation() => (new $class)->setRelation('publication', $publication),
                StageAssignment::class => (new StageAssignment)->setRelation('submission', $submission)
                    ->setRelation('userGroup', (new UserGroup)->forceFill(['role_id' => Role::Manager])),
                default => new $class,
            });
        }
        foreach ($words as $name => $word) {
            $example->setParameter($name, $word);
        }

        $request->setRouteResolver(fn () => $example);

        // The document has all that somebody may send, with every plugin.
        $gate = Gate::getFacadeRoot();
        Gate::swap((clone $gate)->before(fn (?User $user) => true));
        $present = Site::current();
        app()->instance(Site::class, $site);

        try {
            return $this->current->run($context, fn () => $this->plugins->withAll($callback));
        } finally {
            app()->instance(Site::class, $present);
            Gate::swap($gate);
        }
    }

    /** It lets the contexts do everything. */
    private function site(): Site
    {
        return (new Site)->forceFill([
            'primary_locale' => self::LOCALE,
            'supported_locales' => [self::LOCALE],
            'enable_geo_usage_stats' => 'country+region+city',
            'enable_institution_usage_stats' => true,
            'is_sushi_api_public' => true,
            'orcid_enabled' => false,
        ]);
    }

    private function context(): Context
    {
        return (new Context)->forceFill([
            $this->application->context()->key => 0,
            'path' => 'example',
            'primary_locale' => self::LOCALE,
            'supported_form_locales' => [self::LOCALE],
            'supported_locales' => [self::LOCALE],
            'supported_submission_locales' => [self::LOCALE],
            'supported_submission_metadata_locales' => [self::LOCALE],
        ]);
    }
}
