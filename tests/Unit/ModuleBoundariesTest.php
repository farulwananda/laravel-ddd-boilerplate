<?php

/*
| Modules talk to each other only through their public surface:
| <Module>\Contracts (interfaces, DTOs, exceptions) and <Module>\Events.
| App\Shared is the shared kernel every module may use; it knows no module.
*/

arch('the shared kernel does not depend on any module')
    ->expect('App\\Shared')
    ->not->toUse('App\\Modules');

$modules = ['Auth', 'Catalog', 'Order', 'Payment'];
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

    arch("{$module} HTTP channels do not share controllers, requests or resources")
        ->expect("App\\Modules\\{$module}\\Http\\Client")
        ->not->toUse(["App\\Modules\\{$module}\\Http\\Backoffice", "App\\Modules\\{$module}\\Http\\Webhooks"]);

    arch("{$module} backoffice does not use the client channel")
        ->expect("App\\Modules\\{$module}\\Http\\Backoffice")
        ->not->toUse(["App\\Modules\\{$module}\\Http\\Client", "App\\Modules\\{$module}\\Http\\Webhooks"]);

    arch("{$module} actions are final and named *Action")
        ->expect("App\\Modules\\{$module}\\Application\\Actions")
        ->toBeFinal()
        ->toHaveSuffix('Action');
}
