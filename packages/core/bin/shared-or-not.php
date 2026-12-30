<?php

/*
 * Shows where the line between the core and the applications may be in the wrong place, see docs/core-or-application.md:
 *
 *   php packages/core/bin/shared-or-not.php
 *
 * 1. Files of the core that a single application needs. They may belong into it.
 * 2. Files of two applications that are nearly the same. They may belong into the core.
 *
 * Both are only to think about: there can be a good reason. It reads files and starts nothing.
 */

const ALIKE = 0.8;       // this part of the lines is the same
const TOO_SHORT = 12;    // so few lines are alike by chance

chdir(dirname(__DIR__, 3));

$applications = ['OJS' => 'apps/ojs', 'OMP' => 'apps/omp', 'OPS' => 'apps/ops'];
// Beside its own directory.
$parts = [
    'OJS' => ['apps/ojs/plugins', 'packages/default-theme', 'packages/eidos', 'packages/galleys', 'packages/review-export'],
    'OMP' => ['apps/omp/plugins', 'packages/default-theme', 'packages/review-export'],
    'OPS' => ['packages/default-theme', 'packages/galleys'],
];
$directories = ['app', 'bootstrap', 'config', 'database', 'resources', 'routes'];

/** @return list<string> */
function files(string $directory, string $types): array
{
    if (! is_dir($directory)) {
        return [];
    }

    $inside = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    $files = array_map(strval(...), iterator_to_array($inside, false));

    return array_values(array_filter($files, fn (string $file) => preg_match("/\.($types)$/", $file) && ! str_contains($file, '/cache/') && ! str_contains($file, '/tests/')));
}

/** @return list<string> the files of the core that this one names: its classes, and what is included with Package::path() */
function named(string $file): array
{
    $code = file_get_contents($file);
    preg_match_all('/\bPkp\\\\Core\\\\[\w\\\\]+/', $code, $names);
    $classes = $names[0];

    // Without its full name, one from the same directory or below it.
    if (preg_match('/^namespace (Pkp\\\\Core[\w\\\\]*);/m', $code, $namespace)) {
        preg_match_all('/(?<![\w\\\\$>])[A-Z]\w*(\\\\\w+)*/', $code, $names);
        array_push($classes, ...array_map(fn (string $name) => "$namespace[1]\\$name", $names[0]));
    }

    $files = array_map(fn (string $class) => 'packages/core/src/'.strtr(substr($class, strlen('Pkp\Core\\')), '\\', '/').'.php', array_unique($classes));

    foreach (glob('packages/core/routes/{,*/}*.php', GLOB_BRACE) as $routes) {
        if (preg_match('/\W'.basename($routes, '.php').'(\.php)?\W/', $code) && str_contains($code, 'Package::path')) {
            $files[] = $routes;
        }
    }

    return array_values(array_filter($files, is_file(...)));
}

/** @return list<string> the lines that say something, with the same word for a journal, a press and a server */
function lines(string $file): array
{
    $code = preg_replace(['~/\*.*?\*/~s', '~^\s*(//|use |namespace |import ).*$~m'], '', file_get_contents($file));
    $code = preg_replace(['/journal|press|server/i', '/article|book|preprint/i'], ['context', 'work'], $code);

    return array_values(array_filter(array_map(trim(...), explode("\n", $code)), fn (string $line) => strlen($line) > 3));
}

$needs = [];
$own = [];

foreach ($applications as $name => $root) {
    $own[$name] = array_merge(...array_map(fn (string $directory) => files("$root/$directory", 'php|js|vue'), $directories));
    $waiting = [...$own[$name], ...array_merge(...array_map(fn (string $part) => files($part, 'php'), $parts[$name]))];

    foreach (glob('packages/plugins/*/plugin.json') as $plugin) {
        if (in_array(strtolower($name), json_decode(file_get_contents($plugin), true)['apps'], true)) {
            $others = implode('|', array_diff(['Ojs', 'Omp', 'Ops'], [ucfirst(strtolower($name))]));
            array_push($waiting, ...preg_grep("~/src/($others)/~", files(dirname($plugin), 'php'), PREG_GREP_INVERT));
        }
    }

    for ($found = []; $file = array_pop($waiting);) {
        foreach (named($file) as $core) {
            if (! isset($found[$core])) {
                $found[$core] = true;
                $waiting[] = $core;
            }
        }
    }

    foreach ($found as $core => $_) {
        $needs[$core][] = $name;
    }
}

$single = array_filter($needs, fn (array $names) => count($names) === 1);
ksort($single);
echo "Files of the core that a single application needs\n\n";

foreach ($single as $file => [$name]) {
    echo "  $name  $file\n";
}

$pairs = [];
$names = array_keys($own);
$lines = array_map(fn (array $files) => array_filter(array_combine($files, array_map(lines(...), $files)), fn (array $lines) => count($lines) >= TOO_SHORT), $own);

foreach ([[0, 1], [0, 2], [1, 2]] as [$one, $other]) {
    foreach ($lines[$names[$one]] as $file => $left) {
        foreach ($lines[$names[$other]] as $candidate => $right) {
            // Each line as often as both have it.
            $same = 0;
            $size = max(count($left), count($right));

            if (min(count($left), count($right)) >= ALIKE * $size) {
                $times = array_count_values($right);

                foreach ($left as $line) {
                    $same += ($times[$line] ?? 0) > 0 ? 1 : 0;
                    $times[$line] = ($times[$line] ?? 0) - 1;
                }
            }

            if ($same >= ALIKE * $size) {
                $pairs[] = [$same / $size, $size, $file, $candidate];
            }
        }
    }
}

rsort($pairs);
echo "\nNearly the same in two applications\n\n";

foreach ($pairs as [$part, $size, $file, $candidate]) {
    printf("  %3d %% of %3d lines  %s  %s\n", 100 * $part, $size, $file, $candidate);
}
