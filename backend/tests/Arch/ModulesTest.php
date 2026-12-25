<?php

declare(strict_types=1);

const MODULES = [
    'Tenancy', 'Identity', 'Catalog', 'Customers', 'Invoicing', 'Payments',
    'Stock', 'Geo', 'Sync', 'Media', 'Reporting',
];

const FRAMEWORK = ['Illuminate', 'Laravel', 'Carbon', 'Symfony'];

foreach (MODULES as $module) {
    $namespace = "App\\Modules\\{$module}";

    arch("{$module}: the domain knows neither the framework nor the outer layers")
        ->expect("{$namespace}\\Domain")
        ->not->toUse([...FRAMEWORK, "{$namespace}\\Application", "{$namespace}\\Infrastructure", "{$namespace}\\Http"]);

    arch("{$module}: the application layer does not depend on infrastructure or HTTP")
        ->expect("{$namespace}\\Application")
        ->not->toUse(["{$namespace}\\Infrastructure", "{$namespace}\\Http"]);

    $internalsOfOtherModules = [];

    foreach (array_diff(MODULES, [$module]) as $other) {
        foreach (['Domain', 'Application\\UseCases', 'Application\\Ports', 'Application\\Data', 'Infrastructure', 'Http'] as $layer) {
            $internalsOfOtherModules[] = "App\\Modules\\{$other}\\{$layer}";
        }
    }

    arch("{$module}: reaches other modules through their contracts only")
        ->expect($namespace)
        ->not->toUse($internalsOfOtherModules);
}

arch('the shared kernel depends on no module')
    ->expect('App\Shared')
    ->not->toUse('App\Modules');

test('every module on disk is covered by these rules', function (): void {
    $onDisk = array_map(basename(...), glob(__DIR__.'/../../app/Modules/*', GLOB_ONLYDIR) ?: []);

    expect($onDisk)->toEqualCanonicalizing(MODULES);
});
