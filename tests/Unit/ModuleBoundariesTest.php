<?php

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
