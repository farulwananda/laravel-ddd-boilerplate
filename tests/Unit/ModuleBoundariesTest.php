<?php

use App\Shared\Messaging\Message;

/*
| Modules talk to each other only through their public surface:
| <Module>\Contracts (interfaces, DTOs, exceptions) and <Module>\Events.
| App\Shared is the shared kernel every module may use; it knows no module.
*/

arch('the shared kernel does not depend on any module')
    ->expect('App\\Shared')
    ->not->toUse('App\\Modules');

$modules = array_map('basename', glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR));
$channels = ['Client', 'Backoffice', 'Webhooks'];
$internals = ['Domain', 'Application', 'Infrastructure', 'Http', 'Console'];

foreach ($modules as $module) {
    $otherModulesInternals = [];

    foreach (array_diff($modules, [$module]) as $otherModule) {
        foreach ($internals as $layer) {
            $otherModulesInternals[] = "App\\Modules\\{$otherModule}\\{$layer}";
        }
    }

    arch("{$module} uses other modules only through Contracts and Events")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse($otherModulesInternals);

    arch("{$module} domain does not depend on its HTTP or infrastructure layers")
        ->expect("App\\Modules\\{$module}\\Domain")
        ->not->toUse(["App\\Modules\\{$module}\\Http", "App\\Modules\\{$module}\\Infrastructure", 'App\Shared\Http', 'Illuminate\Http']);

    foreach ($channels as $channel) {
        arch("{$module} {$channel} channel does not share classes with the other channels")
            ->expect("App\\Modules\\{$module}\\Http\\{$channel}")
            ->not->toUse(array_map(fn (string $other): string => "App\\Modules\\{$module}\\Http\\{$other}", array_diff($channels, [$channel])));
    }

    arch("{$module} actions are final and named *Action")
        ->expect("App\\Modules\\{$module}\\Application\\Actions")
        ->toBeFinal()
        ->toHaveSuffix('Action');
}

it('keeps contracts and messages to plain values, so another language can speak them', function () use ($modules) {
    $found = [];
    foreach ($modules as $module) {
        foreach (['Contracts', 'Events'] as $surface) {
            foreach (glob(dirname(__DIR__, 2)."/app/Modules/{$module}/{$surface}/*.php") ?: [] as $file) {
                preg_match_all('/^use (Illuminate\\\\(?:Database|Http|Support\\\\Collection)|Carbon)\\b.*;$/m', (string) file_get_contents($file), $matches);
                foreach ($matches[0] as $use) {
                    $found[] = "{$module}/{$surface}/".basename($file).": {$use}";
                }
                if ($surface === 'Events') {
                    $class = "App\\Modules\\{$module}\\Events\\".basename($file, '.php');
                    (new ReflectionClass($class))->isFinal() && is_subclass_of($class, Message::class) || $found[] = "{$class} is not a final Message";
                }
            }
        }
    }

    expect($found)->toBe([]);
});

/*
| Calls between modules run one way, so any module can be moved to its own service (in any language) without a
| cycle: a module calls the Contracts of the modules it depends on, and hears back only through their messages
| (Events, which may go against the arrow). The one exception is each module's *Permission enum, which Auth reads
| to build the role table.
*/
it('has no cycle between modules', function () use ($modules) {
    $calls = [];
    foreach ($modules as $module) {
        $calls[$module] = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2)."/app/Modules/{$module}", FilesystemIterator::SKIP_DOTS)) as $file) {
            preg_match_all('/App\\\\Modules\\\\(\w+)\\\\Contracts\\\\(\w+)/', (string) file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $other, $class]) {
                if ($other !== $module && ! str_ends_with($class, 'Permission')) {
                    $calls[$module][$other] = true;
                }
            }
        }
    }

    $cycle = null;
    $visit = function (string $module, array $path) use (&$visit, &$cycle, $calls): void {
        foreach (array_keys($calls[$module] ?? []) as $next) {
            if (in_array($next, $path, true)) {
                $cycle ??= [...$path, $next];
            } else {
                $visit($next, [...$path, $next]);
            }
        }
    };
    foreach ($modules as $module) {
        $visit($module, [$module]);
    }

    expect($cycle)->toBeNull();
});
