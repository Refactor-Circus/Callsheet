<?php

declare(strict_types=1);

use Dedoc\Scramble\ScrambleServiceProvider;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Workbench\App\Providers\WorkbenchServiceProvider;

/*
 * The committed OpenAPI document and TypeScript client (criteria 3 to 11):
 * both must match the API Callsheet registers, so the Atrium module and
 * other clients build on what the package serves. Regenerate them with
 * `composer client:generate`. Nothing here needs Node: the client is checked
 * through its stamp, and CI's `client` job rebuilds it.
 */

/**
 * Boots Scramble and the workbench provider, which holds the one Scramble
 * configuration and the `workbench:openapi` command `composer
 * client:generate` runs.
 */
trait ExportsCallsheetOpenApi
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ScrambleServiceProvider::class,
            WorkbenchServiceProvider::class,
        ];
    }
}

uses(ExportsCallsheetOpenApi::class);

const CALLSHEET_OPENAPI_REGENERATE = 'openapi.json is out of date: run `composer client:generate` and commit the result.';

const CALLSHEET_CLIENT_REGENERATE = 'The TypeScript client is out of date: run `composer client:generate` and commit the result.';

function callsheetPackagePath(string $path = ''): string
{
    return dirname(__DIR__, 2).($path === '' ? '' : '/'.$path);
}

/**
 * @return array<string, mixed>
 */
function callsheetJsonFile(string $path): array
{
    /** @var array<string, mixed> */
    return json_decode((string) file_get_contents(callsheetPackagePath($path)), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, mixed>
 */
function callsheetOpenApi(): array
{
    return callsheetJsonFile('openapi.json');
}

/**
 * Export the document as `composer client:generate` does (the workbench's
 * `workbench:openapi`, on a fresh in-memory database), into a temporary
 * file, and return its contents. It runs in this test's application, not a
 * `vendor/bin/testbench` process: that one writes a `.env` into the shared
 * Testbench skeleton while it runs, which parallel workers would load.
 */
function callsheetExportedOpenApi(): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'callsheet-openapi-');

    try {
        expect(Artisan::call('workbench:openapi', ['path' => $path]))->toBe(0, Artisan::output());

        return (string) file_get_contents($path);
    } finally {
        @unlink($path);
    }
}

/**
 * Every operation of the committed document, keyed by
 * "operationId METHOD /path".
 *
 * @return array<string, array<string, mixed>>
 */
function callsheetDocumentedOperations(): array
{
    /** @var array<string, array<string, mixed>> $paths */
    $paths = callsheetOpenApi()['paths'];
    $operations = [];

    foreach ($paths as $path => $item) {
        foreach ($item as $method => $operation) {
            if (in_array($method, ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'], true)) {
                /** @var array<string, mixed> $operation */
                $operations[($operation['operationId'] ?? '(none)').' '.strtoupper($method).' '.$path] = $operation;
            }
        }
    }

    ksort($operations);

    return $operations;
}

/**
 * Every registered `callsheet.*` route of Callsheet's own, keyed by name. A
 * route is Callsheet's when its controller is: Keen registers
 * `callsheet.history.index` in Callsheet's group too.
 *
 * @return array<string, RoutingRoute>
 */
function callsheetNamedRoutes(): array
{
    Route::getRoutes()->refreshNameLookups();
    $routes = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if ($route instanceof RoutingRoute
            && str_starts_with((string) $route->getName(), 'callsheet.')
            && str_starts_with((string) $route->getControllerClass(), 'RefactorCircus\\Callsheet\\')) {
            $routes[(string) $route->getName()] = $route;
        }
    }

    return $routes;
}

/**
 * Every registered `callsheet.*` JSON API route (under `callsheet.routes.prefix`),
 * as "name METHOD /path" relative to the prefix the document's server carries.
 *
 * @return list<string>
 */
function callsheetApiOperations(): array
{
    $prefix = trim((string) config('callsheet.routes.prefix'), '/');
    $operations = [];

    foreach (callsheetNamedRoutes() as $name => $route) {
        $uri = trim($route->uri(), '/');

        if (! str_starts_with($uri.'/', $prefix.'/')) {
            continue;
        }

        $uri = (string) preg_replace('#^'.preg_quote($prefix, '#').'(/|$)#', '', $uri);

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $operations[] = "{$name} {$method} /{$uri}";
        }
    }

    sort($operations);

    return $operations;
}

/**
 * Follow a local `$ref` (`#/components/...`) to the value it names.
 *
 * @return array<string, mixed>
 */
function callsheetOpenApiRef(string $ref): array
{
    $value = callsheetOpenApi();

    foreach (explode('/', substr($ref, 2)) as $key) {
        $value = is_array($value) ? ($value[$key] ?? []) : [];
    }

    return is_array($value) ? $value : [];
}

/**
 * The resources that declare their own `schema()` (the MCP output shape),
 * keyed by class basename.
 *
 * @return array<string, class-string>
 */
function callsheetResourcesWithSchemas(): array
{
    $resources = [];

    foreach (glob(callsheetPackagePath('src/Domains/*/Resources/*.php')) ?: [] as $file) {
        $relative = substr($file, strlen(callsheetPackagePath('src/Domains/')), -4);
        $class = 'RefactorCircus\\Callsheet\\Domains\\'.str_replace('/', '\\', $relative);

        if (method_exists($class, 'schema') && (new ReflectionMethod($class, 'schema'))->getDeclaringClass()->getName() === $class) {
            $resources[class_basename($class)] = $class;
        }
    }

    ksort($resources);

    return $resources;
}

it('matches a fresh export of the workbench', function (): void {
    expect(json_decode(callsheetExportedOpenApi(), true, flags: JSON_THROW_ON_ERROR))
        ->toBe(callsheetOpenApi(), CALLSHEET_OPENAPI_REGENERATE);
});

it('exports byte-identical documents twice in a row, from a clean in-memory database', function (): void {
    $first = callsheetExportedOpenApi();

    expect($first)->toBe(callsheetExportedOpenApi())
        ->and($first)->toBe((string) file_get_contents(callsheetPackagePath('openapi.json')), CALLSHEET_OPENAPI_REGENERATE);
});

it('is an OpenAPI 3.1 document of the Callsheet API 1.0.0, served under the route prefix', function (): void {
    $document = callsheetOpenApi();

    expect((string) $document['openapi'])->toStartWith('3.1')
        ->and($document['info'])->toMatchArray(['title' => 'Callsheet API', 'version' => '1.0.0'])
        ->and($document['servers'])->toBe([['url' => '/callsheet']]);
});

// Keen serves Callsheet's history in Callsheet's group; it is Keen's route,
// documented by Keen, not in Callsheet's document. The MCP route is not JSON API.
it('documents no history or MCP operation, though both sit beside the API', function (): void {
    $operationIds = array_map(fn (string $operation): string => explode(' ', $operation)[0], array_keys(callsheetDocumentedOperations()));

    expect(Route::has('callsheet.history.index'))->toBeTrue()
        ->and(array_keys(callsheetNamedRoutes()))->not->toContain('callsheet.history.index')
        ->and($operationIds)->not->toContain('callsheet.history.index')
        ->and(array_keys((array) callsheetOpenApi()['paths']))->not->toContain('/history')
        ->and(array_filter(array_keys((array) callsheetOpenApi()['paths']), fn (string $path): bool => str_contains($path, 'mcp')))->toBe([]);
});

it('documents every callsheet API route once, under its route name', function (): void {
    $routes = callsheetApiOperations();

    expect($routes)->toHaveCount(34)
        ->toContain(
            'callsheet.contacts.index GET /contacts',
            'callsheet.contacts.show GET /contacts/{contact}',
            'callsheet.contacts.addresses.store POST /contacts/{contact}/addresses',
            'callsheet.contacts.points.store POST /contacts/{contact}/contact-points',
            'callsheet.countries.show GET /countries/{code}',
            'callsheet.contacts.export GET /contacts/export',
            'callsheet.contacts.import POST /contacts/import',
            'callsheet.contacts.merge POST /contacts/merge',
            'callsheet.defaults.update PUT /defaults/{purpose}',
            'callsheet.stats.show GET /stats',
            'callsheet.privacy.erase-matching POST /privacy/erase-matching',
        )->and(array_keys(callsheetDocumentedOperations()))->toBe($routes);
});

it('answers every operation with a typed body, or no content', function (): void {
    foreach (callsheetDocumentedOperations() as $key => $operation) {
        /** @var array<string, array<string, mixed>> $responses */
        $responses = $operation['responses'];
        $success = array_filter($responses, fn (string|int $status): bool => str_starts_with((string) $status, '2'), ARRAY_FILTER_USE_KEY);

        expect($success)->toHaveCount(1, $key);

        $status = (string) array_key_first($success);
        $content = $success[$status]['content'] ?? null;

        if ($status === '204') {
            expect($content)->toBeNull($key);

            continue;
        }

        expect($content)->toBeArray($key);

        if (str_contains($key, 'callsheet.contacts.export ')) {
            continue;
        }

        $schema = $content['application/json']['schema'] ?? null;

        expect($schema)->toBeArray($key)
            ->and($schema['type'] ?? null)->toBe('object', $key)
            ->and($schema['properties'] ?? [])->not->toBeEmpty($key);
    }
});

it('names a summary for every operation', function (): void {
    foreach (callsheetDocumentedOperations() as $key => $operation) {
        expect((string) ($operation['summary'] ?? ''))->not->toBe('', $key);
    }
});

it('answers one resource, a list of them or a page of them', function (string $path, string $method, string $status, string $kind, string $resource): void {
    $schema = callsheetOpenApi()['paths'][$path][$method]['responses'][$status]['content']['application/json']['schema'];
    $ref = ['$ref' => '#/components/schemas/'.$resource];

    match ($kind) {
        'item' => expect($schema['properties']['data'])->toBe($ref),
        'list' => expect($schema['properties']['data'])->toBe(['items' => $ref, 'type' => 'array']),
        'page' => expect(array_keys($schema['properties']))->toEqualCanonicalizing(['data', 'links', 'meta'])
            ->and($schema['properties']['data']['items'])->toBe($ref)
            ->and(array_keys($schema['properties']['meta']['properties']))->toContain('current_page', 'last_page', 'per_page', 'total'),
    };
})->with([
    ['/contacts', 'get', '200', 'page', 'ContactResource'],
    ['/addresses', 'get', '200', 'page', 'AddressResource'],
    ['/contacts', 'post', '201', 'item', 'ContactResource'],
    ['/contacts/{contact}/addresses', 'post', '201', 'item', 'AddressResource'],
    ['/addresses/{address}', 'patch', '200', 'item', 'AddressResource'],
    ['/countries', 'get', '200', 'list', 'CountryResource'],
    ['/countries/{code}', 'get', '200', 'item', 'AddressFormatResource'],
    ['/contacts/{contact}/contact-points', 'get', '200', 'list', 'ContactPointResource'],
    ['/contacts/duplicates', 'get', '200', 'list', 'DuplicateCandidateResource'],
    ['/defaults', 'get', '200', 'list', 'DefaultAddressResource'],
    ['/stats', 'get', '200', 'item', 'StatsResource'],
]);

it('lists the addresses on file beside the page', function (): void {
    $meta = callsheetOpenApi()['paths']['/addresses']['get']['responses']['200']['content']['application/json']['schema']['properties']['meta'];

    expect($meta['properties']['on_file']['items'])->toBe(['$ref' => '#/components/schemas/ResolvedAddressResource']);
});

it('describes every resource with the fields its schema() declares', function (string $resource, string $class): void {
    $component = callsheetOpenApiRef('#/components/schemas/'.$resource);
    /** @var array<string, mixed> $declared */
    $declared = $class::schema(new JsonSchemaTypeFactory);

    expect($component)->not->toBe([], "{$resource} is not a component of openapi.json")
        ->and(array_keys((array) ($component['properties'] ?? [])))->toEqualCanonicalizing(array_keys($declared));
})->with(function (): array {
    $cases = [];

    foreach (callsheetResourcesWithSchemas() as $resource => $class) {
        $cases[$resource] = [$resource, $class];
    }

    return $cases;
});

it('documents the stats the Atrium widgets read', function (): void {
    $properties = callsheetOpenApiRef('#/components/schemas/StatsResource')['properties'];

    expect($properties)->toHaveKeys(['contacts_by_scope', 'recent_contacts', 'addresses_needing_attention', 'attention_addresses'])
        ->and(array_keys($properties['recent_contacts']['items']['properties']))->toEqualCanonicalizing(['id', 'display_name', 'kind', 'updated_at']);
});

it('serves vCard and jCard from the export, and a vCard from a contact', function (): void {
    $paths = (array) callsheetOpenApi()['paths'];

    expect(array_keys($paths['/contacts/export']['get']['responses']['200']['content']))->toEqualCanonicalizing(['text/vcard', 'application/vcard+json'])
        ->and(array_keys($paths['/contacts/{contact}']['get']['responses']['200']['content']))->toEqualCanonicalizing(['application/json', 'text/vcard'])
        ->and(collect($paths['/contacts/export']['get']['parameters'])->firstWhere('name', 'format')['schema']['enum'])->toBe(['vcard', 'jcard']);
});

it('imports one file as a multipart upload', function (): void {
    $body = callsheetOpenApi()['paths']['/contacts/import']['post']['requestBody'];
    $schema = callsheetOpenApiRef((string) $body['content']['multipart/form-data']['schema']['$ref']);

    expect($body['required'])->toBeTrue()
        ->and($schema['required'])->toBe(['file'])
        ->and($schema['properties']['file']['format'])->toBe('binary');
});

it('documents a path parameter only in the path', function (): void {
    foreach (callsheetDocumentedOperations() as $key => $operation) {
        /** @var list<array{in: string, name: string}> $parameters */
        $parameters = $operation['parameters'] ?? [];
        $inPath = array_column(array_filter($parameters, fn (array $parameter): bool => $parameter['in'] === 'path'), 'name');
        $elsewhere = array_column(array_filter($parameters, fn (array $parameter): bool => $parameter['in'] !== 'path'), 'name');
        $body = $operation['requestBody']['content']['application/json']['schema']['$ref'] ?? null;
        $fields = is_string($body) ? array_keys((array) (callsheetOpenApiRef($body)['properties'] ?? [])) : [];

        expect(array_intersect($inPath, [...$elsewhere, ...$fields]))->toBe([], $key);
    }
});

it('is pretty-printed with sorted keys', function (): void {
    $sorted = function (mixed $value) use (&$sorted): bool {
        if (! is_array($value)) {
            return true;
        }

        if (! array_is_list($value)) {
            $keys = array_map(strval(...), array_keys($value));
            $expected = $keys;
            sort($expected, SORT_STRING);

            if ($keys !== $expected) {
                return false;
            }
        }

        return array_all($value, fn (mixed $item): bool => $sorted($item));
    };

    $contents = (string) file_get_contents(callsheetPackagePath('openapi.json'));

    expect($contents)->toStartWith("{\n    \"")
        ->and($contents)->toEndWith("}\n")
        ->and($sorted(callsheetOpenApi()))->toBeTrue();
});

it('holds no machine-specific value', function (): void {
    $json = (string) file_get_contents(callsheetPackagePath('openapi.json'));

    expect($json)->not->toContain(callsheetPackagePath())
        ->not->toContain('base64:')
        ->not->toContain('file://')
        ->not->toContain('localhost')
        ->not->toMatch('#/(Users|home|private|tmp|var/folders)/#');
});

/**
 * A file of the generated client, as a string.
 */
function callsheetClientFile(string $path): string
{
    return (string) file_get_contents(callsheetPackagePath('client/'.$path));
}

it('stamps the client with the committed openapi.json', function (): void {
    $stamp = trim(callsheetClientFile('openapi.sha256'));
    $expected = hash('sha256', str_replace("\r\n", "\n", (string) file_get_contents(callsheetPackagePath('openapi.json'))));

    expect($stamp)->toBe($expected, CALLSHEET_CLIENT_REGENERATE);
});

it('writes the stamp with bin/client-stamp.php', function (): void {
    $source = (string) file_get_contents(callsheetPackagePath('bin/client-stamp.php'));

    expect($source)->toContain("'/openapi.json'")
        ->toContain("'/client/openapi.sha256'")
        ->toContain("hash('sha256'");
});

it('commits the generated schema and the built client', function (string $path): void {
    expect(callsheetPackagePath('client/'.$path))->toBeFile();
})->with([
    'src/schema.d.ts',
    'src/index.ts',
    'dist/index.js',
    'dist/index.d.ts',
    'package.json',
    'package-lock.json',
    'tsconfig.json',
    'openapi.sha256',
]);

it('generates the schema from every documented path', function (): void {
    $schema = callsheetClientFile('src/schema.d.ts');

    expect($schema)->toContain('export interface paths', 'export interface components');

    foreach (array_keys((array) callsheetOpenApi()['paths']) as $path) {
        expect(str_contains($schema, '"'.$path.'": {'))->toBeTrue(CALLSHEET_CLIENT_REGENERATE.' Missing: '.$path);
    }
});

it('publishes @refactor-circus/callsheet-client 1.0.0 as an esm package built into dist', function (): void {
    $manifest = callsheetJsonFile('client/package.json');

    expect($manifest['name'])->toBe('@refactor-circus/callsheet-client')
        ->and($manifest['version'])->toBe('1.0.0')
        ->and($manifest['type'])->toBe('module')
        ->and($manifest['types'])->toBe('./dist/index.d.ts')
        ->and($manifest['exports'])->toBe([
            '.' => [
                'types' => './dist/index.d.ts',
                'import' => './dist/index.js',
            ],
        ]);
});

it('depends on openapi-fetch only and pins its generators exactly', function (): void {
    $manifest = callsheetJsonFile('client/package.json');
    $devDependencies = (array) $manifest['devDependencies'];

    expect(array_keys((array) $manifest['dependencies']))->toBe(['openapi-fetch'])
        ->and($devDependencies)->toHaveKeys(['openapi-typescript', 'typescript'])
        ->and($devDependencies)->not->toHaveKey('openapi-fetch');

    foreach (['openapi-typescript', 'typescript'] as $package) {
        expect((string) $devDependencies[$package])->toMatch('/^\d+\.\d+\.\d+$/');
    }
});

it('generates the schema from openapi.json, builds with tsc and type-checks', function (): void {
    expect((array) callsheetJsonFile('client/package.json')['scripts'])->toMatchArray([
        'generate' => 'openapi-typescript ../openapi.json -o src/schema.d.ts --empty-objects-unknown && tsc -p tsconfig.json',
        'typecheck' => 'tsc -p tsconfig.json --noEmit',
    ]);
});

it('exports createCallsheetClient, CallsheetClient and the schema types', function (string $file): void {
    $source = callsheetClientFile($file);

    expect($source)->toMatch('/export (declare )?function createCallsheetClient\(options: CallsheetClientOptions\)/')
        ->toMatch('/export type CallsheetClientOptions = ClientOptions & \{\s*baseUrl: string;\s*\}/')
        ->toMatch('/export type CallsheetClient\b/')
        ->toMatch('/export type \{[^}]*\bpaths\b[^}]*\}/')
        ->toMatch('/export type \{[^}]*\bcomponents\b[^}]*\}/');
})->with(['src/index.ts', 'dist/index.d.ts']);

it('builds createCallsheetClient on openapi-fetch', function (): void {
    expect(callsheetClientFile('dist/index.js'))
        ->toContain("import createClient from 'openapi-fetch';")
        ->toContain('export function createCallsheetClient(options) {');
});

it('regenerates through composer client:generate, with Scramble for the workbench only', function (): void {
    $composer = callsheetJsonFile('composer.json');

    /** @var array<string, array<int, string>> $scripts */
    $scripts = $composer['scripts'];

    expect($composer['require-dev'])->toHaveKey('dedoc/scramble')
        ->and($composer['require'])->not->toHaveKey('dedoc/scramble')
        ->and($composer['suggest'] ?? [])->not->toHaveKey('dedoc/scramble')
        ->and($scripts['client:generate'])->toBe([
            '@php vendor/bin/testbench workbench:openapi openapi.json',
            'npm --prefix client ci',
            'npm --prefix client run generate',
            '@php bin/client-stamp.php',
        ]);
});

it('checks the document and the client in CI', function (): void {
    $workflow = (string) file_get_contents(callsheetPackagePath('.github/workflows/tests.yml'));

    expect($workflow)->toContain('  client:')
        ->and($workflow)->toContain('composer client:generate')
        ->and($workflow)->toContain('npm --prefix client run typecheck')
        ->and($workflow)->toContain('git diff --exit-code -- openapi.json client');
});

it('ships openapi.json and the client, and keeps client dependencies out of git', function (): void {
    $attributes = (string) file_get_contents(callsheetPackagePath('.gitattributes'));
    $ignored = array_map(trim(...), file(callsheetPackagePath('.gitignore')) ?: []);

    expect($attributes)->not->toMatch('#^/?(client|openapi\.json|bin)\b.*export-ignore#m')
        ->and($ignored)->toContain('/client/node_modules')
        ->and($ignored)->not->toContain('/client/dist');
});
