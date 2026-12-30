<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Arr;
use PhpToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Decisions\AuthorFee;
use Pkp\Core\Http\Requests\BulkEmailRecipientsRequest;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Mail\AuthorMails;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Queries\FurtherFilters;
use Pkp\Core\Submissions\StartQuestions;
use Pkp\Core\Usage\UsageTables;
use Pkp\Core\Website\Slots;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

/**
 * Keeps the core free of its applications, so that each of them can take a copy of it and go. It only reads files, and
 * runs with the tests of every application.
 */
final class BorderTest extends TestCase
{
    /** The words, tables and products of single applications. Those of PKP as a whole are context, section, submission, publication, representation. */
    private const string WORDS = '/presses|servers(?![a-z])|series|[\'"]o[jmp]s[\'"]|publication_?format|journal|(?<!\w)article(?!s?>)|issue(?!r|d)|galley|(?<!un)subscription|monograph|chapter|preprint/i';

    /** Classes of the core that an application extends, beside those that are abstract. */
    private const array MADE_FOR_EXTENDING = [
        ContextFeatures::class,
        AuthorFee::class,
        BulkEmailRecipientsRequest::class,
        ListRequest::class,
        StatisticsRequest::class,
        AuthorMails::class,
        FurtherFilters::class,
        StartQuestions::class,
    ];

    /** A question has three methods at most. These have four: two were there before the rule, and UsageTables would hide the fourth answer in its lists. */
    private const array TOO_BIG = [NotificationKind::class => 4, PaymentKind::class => 4, UsageTables::class => 4];

    /** Methods of questions that return nothing. They were there before the rule: it would be an event today. */
    private const array NOT_ANSWERING = [FurtherFilters::class => ['apply']];

    /** What commands and plugins are called needs an answer before there is a definition. Everybody else asks the definition. */
    private const array MAY_ASK_WHICH_APPLICATION = [
        'src/Console/Commands/ApplicationCommand.php',
        'src/Plugins/PluginManager.php',
    ];

    /** Whatever an application publishes, its lists of references name articles in journals, and other systems have names for these. */
    private const array DESCRIBE_REFERENCES = ['crossref/src/Xml/ReferencesXml.php'];

    /** They get what they work with from the one who makes them, not from the container. */
    private const array MADE_BY_HAND = [
        'src/Access/SubmissionFileRules.php',
        'src/Feeds/FeedTerm.php',
        'src/Mail/Variables/PublicationVariables.php',
        'src/Mail/Variables/SubmissionVariables.php',
        'src/Plugins/Plugin.php',
    ];

    public function test_the_core_names_no_class_of_an_application(): void
    {
        $found = [];

        foreach (self::files('src', 'config', 'database', 'routes', 'resources') as $path => $file) {
            foreach (self::code($file) as $line => $code) {
                if (self::namesApplication($code)) {
                    $found[] = "$path:$line";
                }
            }
        }

        $this->assertSame([], $found, 'The core does not know its applications. Ask in ApplicationDefinition, or send an event.');
    }

    /** Otherwise it becomes an `if` on the application. */
    public function test_the_core_does_not_ask_which_application_it_is(): void
    {
        $found = [];

        foreach (self::files('src', 'config', 'database', 'routes', 'resources') as $path => $file) {
            if (str_contains(implode(self::code($file)), 'pkp.app')) {
                $found[] = $path;
            }
        }

        sort($found);
        $this->assertSame(self::MAY_ASK_WHICH_APPLICATION, $found);
    }

    /** What a shared plugin has for one application is in a directory with its name, and only there it may name its classes. */
    public function test_a_shared_plugin_names_an_application_only_in_its_directory(): void
    {
        $found = [];

        foreach (self::sharedPlugins() as $manifest) {
            $apps = json_decode((string) file_get_contents($manifest), true)['apps'] ?? [];
            $this->assertSame([], array_diff($apps, ['ojs', 'omp', 'ops']), $manifest);

            foreach (self::filesIn(dirname($manifest)) as $file) {
                $path = substr($file, strlen(dirname($manifest, 2)) + 1);
                $app = preg_match('~^[^/]+/src/(Ojs|Omp|Ops)/~', $path, $directory) ? strtolower($directory[1]) : null;

                if ($app === null ? self::namesApplication(implode("\n", self::code($file))) : ! in_array($app, $apps, true)) {
                    $found[] = $path;
                }
            }
        }

        $this->assertSame([], $found);
    }

    /** @return list<string> their plugin.json, also of the examples for developers */
    private static function sharedPlugins(): array
    {
        return glob(dirname(__DIR__, 2).'/plugins/{,tests/}*/plugin.json', GLOB_BRACE) ?: [];
    }

    /** They speak to a press and a preprint server as well. Translations follow the English texts. */
    public function test_a_shared_plugin_has_no_words_of_a_single_application(): void
    {
        $found = [];
        $plugins = dirname(__DIR__, 2).'/plugins';

        foreach (array_map(dirname(...), self::sharedPlugins()) as $plugin) {
            foreach (self::filesIn("$plugin/src") as $file) {
                if (! preg_match('~/src/(Ojs|Omp|Ops)/~', $file) && ! in_array(substr($file, strlen("$plugins/")), self::DESCRIBE_REFERENCES, true)) {
                    $found = [...$found, ...preg_grep(self::WORDS, self::code($file))];
                }
            }

            foreach (glob("$plugin/lang/en/*.po") ?: [] as $file) {
                $found = [...$found, ...preg_grep(self::WORDS, preg_grep('/^(msgstr )?"/', file($file, FILE_IGNORE_NEW_LINES)))];
            }
        }

        $this->assertSame([], $found);
    }

    /** What is there already is in leftovers.php. The numbers there can only get smaller. */
    public function test_the_core_has_no_words_of_a_single_application(): void
    {
        $left = require __DIR__.'/leftovers.php';
        $found = [];

        foreach (self::files('src', 'config', 'database/factories', 'routes') as $path => $file) {
            $count = array_sum(array_map(fn (string $code) => preg_match_all(self::WORDS, $code), self::code($file)));

            if ($count > 0) {
                $found[$path] = $count;
            }
        }

        ksort($found);
        $more = array_filter($found, fn (int $count, string $path) => $count > ($left[$path] ?? 0), ARRAY_FILTER_USE_BOTH);
        $this->assertSame([], $more, 'Words of one application in the core. What is only for a journal belongs into its application.');
        $this->assertSame($left, $found, 'There are fewer than before: write the new numbers into leftovers.php.');
    }

    /** An application calls the core. It does not change it by extending its classes. */
    public function test_classes_are_final_unless_they_are_made_for_extending(): void
    {
        $open = [];

        foreach (self::files('src') as $path => $file) {
            if (preg_match('/^(?:readonly )?class (\w+)/m', file_get_contents($file), $name)) {
                $open[] = 'Pkp\\Core\\'.str_replace(['src/', '/', '.php'], ['', '\\', ''], $path);
            }
        }

        sort($open);
        $this->assertSame(self::MADE_FOR_EXTENDING, $open);
    }

    public function test_the_definition_stays_small(): void
    {
        $methods = array_filter(new ReflectionClass(ApplicationDefinition::class)->getMethods(ReflectionMethod::IS_PUBLIC), fn (ReflectionMethod $method) => ! $method->isStatic());

        $this->assertLessThanOrEqual(ApplicationDefinition::LIMIT, count($methods), 'First move a question into the application: its own controller that calls actions of the core.');
    }

    /** What belongs where is said in docs/core-or-application.md. Often the application can hand over a value, and no question is needed. */
    public function test_every_question_to_an_application_has_a_reason(): void
    {
        $found = [];

        foreach (self::files('src') as $path => $file) {
            $class = 'Pkp\\Core\\'.strtr(substr($path, strlen('src/'), -strlen('.php')), '/', '\\');

            // Contracts are for plugins as well, and names.php has them.
            if (preg_match('/^(interface|(abstract |readonly )*class) /m', (string) file_get_contents($file)) && ! str_starts_with($path, 'src/Extensions/Contracts/')) {
                $reflection = new ReflectionClass($class);

                if ($reflection->isInterface() || in_array($class, self::MADE_FOR_EXTENDING, true) || $reflection->getMethods(ReflectionMethod::IS_ABSTRACT) !== []) {
                    $found[] = $class;
                }
            }
        }

        $reasons = require __DIR__.'/questions.php';
        $this->assertSame([], array_values(array_diff($found, array_keys($reasons))), 'The core asks something new. Write into questions.php why.');
        $this->assertSame([], array_values(array_diff(array_keys($reasons), $found)), 'This is not asked any more. Take it out of questions.php.');

        foreach (array_filter($reasons, is_array(...)) as $question => $sentences) {
            $this->assertEqualsCanonicalizing(array_column(self::methodsOf($question), 'name'), array_keys($sentences), "Every method of $question needs its reason in questions.php.");
        }

        foreach (Arr::flatten($reasons) as $sentence) {
            $this->assertMatchesRegularExpression('/^\S+ .{15,}\.$/', $sentence, 'A reason is a sentence.');
        }
    }

    #[DataProvider('questions')]
    public function test_a_question_is_small(string $question): void
    {
        $methods = self::methodsOf($question);
        $silent = array_filter($methods, fn (ReflectionMethod $method) => (string) $method->getReturnType() === 'void');

        $this->assertLessThanOrEqual(self::TOO_BIG[$question] ?? 3, count($methods));
        $this->assertSame(self::NOT_ANSWERING[$question] ?? [], array_column($silent, 'name'), 'What returns nothing is an event.');
    }

    /** @return iterable<string, array{class-string}> the definition has a test of its own */
    public static function questions(): iterable
    {
        foreach (array_filter(require __DIR__.'/questions.php', is_array(...)) as $question => $sentences) {
            if ($question !== ApplicationDefinition::class) {
                yield class_basename($question) => [$question];
            }
        }
    }

    /**
     * @param  class-string  $question
     * @return list<ReflectionMethod> what an application can answer
     */
    private static function methodsOf(string $question): array
    {
        return array_values(array_filter(
            new ReflectionClass($question)->getMethods(),
            fn (ReflectionMethod $method) => $method->class === $question && ! $method->isPrivate() && ! $method->isFinal() && ! $method->isStatic() && ! $method->isConstructor(),
        ));
    }

    /** Whom the container makes gets the definition in the constructor. current() is for those who have none. */
    public function test_the_definition_is_injected(): void
    {
        $found = [];

        foreach (self::files('src') as $path => $file) {
            $code = implode(' ', self::code($file));

            // Eloquent makes the models.
            if (! str_starts_with($path, 'src/Models/') && str_contains($code, '__construct') && str_contains($code, 'ApplicationDefinition :: current')) {
                $found[] = $path;
            }
        }

        sort($found);
        $this->assertSame(self::MADE_BY_HAND, $found);
    }

    /** Plugins and databases know them. A new one is added to names.php, and none ever leaves it. */
    public function test_names_stay(): void
    {
        $in = function (string $directory): array {
            $names = array_map(fn (string $file) => basename($file, '.php'), glob(dirname(__DIR__)."/$directory/*.php") ?: []);
            sort($names);

            return $names;
        };

        $this->assertSame(require __DIR__.'/names.php', [
            'events' => $in('src/Events'),
            'contracts' => $in('src/Extensions/Contracts'),
            'slots' => new ReflectionClass(Slots::class)->getConstant('NAMES'),
            'migrations' => $in('database/migrations'),
        ]);
    }

    /** `model:prune` finds the models of the application by itself, but not those of the core. */
    public function test_old_rows_of_the_core_are_deleted(): void
    {
        $prunable = array_filter(glob(dirname(__DIR__).'/src/Models/*.php'), fn (string $file) => str_contains(implode(' ', self::code($file)), 'Prunable'));
        $names = array_map(fn (string $file) => basename($file, '.php').'::class', array_values($prunable));
        $scheduled = [];

        // Not every application has the tables of payments.
        foreach (['console.php', 'console/payments.php'] as $file) {
            preg_match("/'--model' => \[(.*?)]/", file_get_contents(dirname(__DIR__)."/routes/$file"), $found);
            array_push($scheduled, ...explode(', ', $found[1]));
        }

        sort($scheduled);
        $this->assertNotSame([], $names);
        $this->assertSame($names, $scheduled, 'Name them in routes/console.php.');
    }

    /** @return iterable<string, string> their full names by the path in the core */
    private static function files(string ...$directories): iterable
    {
        foreach ($directories as $directory) {
            foreach (self::filesIn(dirname(__DIR__)."/$directory") as $file) {
                yield substr($file, strlen(dirname(__DIR__)) + 1) => $file;
            }
        }
    }

    /** @return iterable<string> */
    private static function filesIn(string $directory): iterable
    {
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                yield $file->getPathname();
            }
        }
    }

    private static function namesApplication(string $code): bool
    {
        return preg_match('/(?<![\w\\\\])\\\\?App\\\\/', $code) === 1;
    }

    /** @return array<int, string> the lines without their comments */
    private static function code(string $file): array
    {
        $lines = [];

        foreach (PhpToken::tokenize(file_get_contents($file)) as $token) {
            if (! $token->is([T_COMMENT, T_DOC_COMMENT, T_WHITESPACE])) {
                $lines[$token->line] = ($lines[$token->line] ?? '').' '.$token->text;
            }
        }

        return $lines;
    }
}
