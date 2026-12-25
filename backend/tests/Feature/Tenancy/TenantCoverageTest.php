<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/** Tables that hold no tenant business data. Adding one here is a decision, not a fix for a red test. */
const TABLES_WITHOUT_TENANT = [
    'tenants', 'personal_access_tokens', 'migrations',
    'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
];

const MODELS_WITHOUT_TENANT = [Tenant::class, PersonalAccessToken::class];

test('every data table has a tenant_id', function (): void {
    $tables = Schema::getTableListing(schema: Schema::getCurrentSchemaName(), schemaQualified: false);
    $missing = array_filter(
        array_diff($tables, TABLES_WITHOUT_TENANT),
        fn (string $table): bool => ! Schema::hasColumn($table, 'tenant_id'),
    );

    expect($tables)->toContain('users')->and($missing)->toBeEmpty();
});

test('every module model belongs to a tenant', function (): void {
    $models = collect(File::allFiles(app_path('Modules')))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php' && ! str_contains($file->getPathname(), 'Migrations') && ! str_ends_with($file->getFilename(), 'routes.php') && ! str_ends_with($file->getFilename(), 'routes.public.php'))
        ->map(fn (SplFileInfo $file): string => 'App'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen(app_path()))))
        ->filter(fn (string $class): bool => is_subclass_of($class, Model::class))
        ->values();

    $unprotected = $models->reject(
        fn (string $class): bool => in_array($class, MODELS_WITHOUT_TENANT, true)
            || in_array(BelongsToTenant::class, class_uses_recursive($class), true),
    );

    expect($models->count())->toBeGreaterThanOrEqual(3)->and($unprotected->all())->toBeEmpty();
});
