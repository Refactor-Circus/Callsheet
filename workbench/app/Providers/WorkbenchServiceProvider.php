<?php

namespace Workbench\App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Server;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Console\Command;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use LogicException;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressCheckResource;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressFormatResource;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Address\Resources\CountryResource;
use RefactorCircus\Callsheet\Domains\Address\Resources\SubdivisionResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\DuplicateCandidateResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\LookupRowResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\StatsResource;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use stdClass;
use Workbench\App\Models\Organization;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;

/**
 * Turns the workbench into a demo host: Callsheet on the workbench User, with
 * teams and organizations as scopes and its JSON API mounted.
 *
 * It also holds the one Scramble configuration `workbench:openapi` exports
 * openapi.json with (`composer client:generate`). Scramble is a dev
 * dependency: nothing in src/ knows about it.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * The document's version: Callsheet's.
     */
    public const string VERSION = '1.0.0';

    /**
     * The resources whose component schema is their own `schema()`, the
     * shape the MCP tools declare too.
     *
     * @var list<class-string>
     */
    public const array RESOURCES = [
        AddressCheckResource::class,
        AddressFormatResource::class,
        AddressResource::class,
        ContactPointResource::class,
        ContactResource::class,
        CountryResource::class,
        DefaultAddressResource::class,
        DuplicateCandidateResource::class,
        LookupRowResource::class,
        ResolvedAddressResource::class,
        StatsResource::class,
        SubdivisionResource::class,
    ];

    /**
     * What each JSON route's success body holds: one resource (`item`), a
     * list of them (`list`), a page of them (`page`), or a hand-written
     * schema (`raw`, keyed by its name in `rawBodies()`).
     *
     * @var array<string, array{0: 'item'|'list'|'page'|'raw', 1: string}>
     */
    public const array RESPONSES = [
        'callsheet.addresses.apply-suggestion' => ['item', AddressResource::class],
        'callsheet.addresses.check' => ['item', AddressCheckResource::class],
        'callsheet.addresses.index' => ['raw', 'addresses'],
        'callsheet.addresses.lookup' => ['list', LookupRowResource::class],
        'callsheet.addresses.show' => ['item', AddressResource::class],
        'callsheet.addresses.update' => ['item', AddressResource::class],
        'callsheet.addresses.verify' => ['item', AddressResource::class],
        'callsheet.contacts.addresses.store' => ['item', AddressResource::class],
        'callsheet.contacts.copy' => ['item', ContactResource::class],
        'callsheet.contacts.duplicates' => ['list', DuplicateCandidateResource::class],
        'callsheet.contacts.export' => ['raw', 'export'],
        'callsheet.contacts.import' => ['raw', 'import'],
        'callsheet.contacts.index' => ['page', ContactResource::class],
        'callsheet.contacts.lookup' => ['list', LookupRowResource::class],
        'callsheet.contacts.merge' => ['raw', 'merge'],
        'callsheet.contacts.points.index' => ['list', ContactPointResource::class],
        'callsheet.contacts.points.store' => ['item', ContactPointResource::class],
        'callsheet.contacts.show' => ['raw', 'contact'],
        'callsheet.contacts.store' => ['item', ContactResource::class],
        'callsheet.contacts.update' => ['item', ContactResource::class],
        'callsheet.countries.index' => ['list', CountryResource::class],
        'callsheet.countries.show' => ['item', AddressFormatResource::class],
        'callsheet.defaults.index' => ['list', DefaultAddressResource::class],
        'callsheet.defaults.update' => ['item', DefaultAddressResource::class],
        'callsheet.points.update' => ['item', ContactPointResource::class],
        'callsheet.privacy.erase-matching' => ['raw', 'erased'],
        'callsheet.resolve.show' => ['raw', 'resolved'],
        'callsheet.self.export' => ['raw', 'subject'],
        'callsheet.self.show' => ['item', ContactResource::class],
        'callsheet.stats.show' => ['item', StatsResource::class],
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        config([
            'auth.providers.users.model' => User::class,
            'callsheet.routes.enabled' => true,
            'callsheet.owners' => ['user' => User::class],
            'callsheet.scopes' => ['team' => Team::class, 'organization' => Organization::class],
            // Always generate: a cached document could be stale.
            'scramble.cache.store' => null,
        ]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadHostMigrations();

        // After every provider booted, so Scramble's own boot, which loads
        // config('scramble'), cannot overwrite it.
        $this->app->booted(fn () => $this->documentApi());

        if ($this->app->runningInConsole()) {
            $this->registerOpenApiCommand();
        }
    }

    /**
     * Callsheet and Keen load none of their migrations: a host publishes
     * them. The workbench is the host here.
     */
    private function loadHostMigrations(): void
    {
        $root = dirname(__DIR__, 3);

        $this->loadMigrationsFrom($root.'/vendor/refactor-circus/keen/database/migrations');
        $this->loadMigrationsFrom($root.'/database/migrations');
    }

    /**
     * Pin the export to Callsheet's JSON API and to fixed values, so the
     * committed openapi.json changes only when the API does: Callsheet's own
     * routes named `callsheet.*` under `callsheet.routes.prefix` (never the
     * MCP route or the history route Keen serves), each under its route name.
     */
    private function documentApi(): void
    {
        $prefix = trim(config()->string('callsheet.routes.prefix'), '/');
        $scramble = Scramble::configure();

        $scramble->routes(fn (Route $route): bool => self::isApiRoute($route, $prefix));

        $scramble
            ->useConfig(array_replace_recursive((array) config('scramble'), [
                'api_path' => $prefix,
                'info' => [
                    'version' => self::VERSION,
                    'description' => 'The Callsheet JSON API: contacts, international postal addresses and contact points, defaults and resolution, duplicates and merge, vCard and jCard interchange, and privacy tooling. Paths are relative to the `callsheet.routes.prefix` of the host application.',
                ],
                'ui' => ['title' => 'Callsheet API'],
            ]))
            ->withOperationTransformers(function (Operation $operation, RouteInfo $routeInfo): void {
                $name = (string) $routeInfo->route->getName();

                $operation->setOperationId($name);

                if (isset(self::RESPONSES[$name])) {
                    self::describeSuccess($operation, ...self::RESPONSES[$name]);
                }
            })
            // A relative server instead of one built from APP_URL: clients
            // pass their own base URL, prefix included.
            ->withDocumentTransformers(function (OpenApi $openApi) use ($prefix): void {
                $openApi->servers = [new Server('/'.$prefix)];

                self::useResourceSchemas($openApi);
            });
    }

    /**
     * Whether a route is one of Callsheet's JSON API routes: named
     * `callsheet.*`, answered by a Callsheet controller, under the prefix.
     */
    public static function isApiRoute(Route $route, string $prefix): bool
    {
        return str_starts_with((string) $route->getName(), 'callsheet.')
            && str_starts_with((string) $route->getControllerClass(), 'RefactorCircus\\Callsheet\\')
            && str_starts_with(trim($route->uri(), '/').'/', $prefix.'/');
    }

    /**
     * Scramble infers a resource's fields from `toArray()` and the model,
     * and leaves nested lists untyped. Each resource already declares its
     * payload as JSON Schema for its MCP tools: use that, so the document
     * matches the tools' output schemas.
     */
    private static function useResourceSchemas(OpenApi $openApi): void
    {
        $factory = new JsonSchemaTypeFactory;

        foreach (self::RESOURCES as $resource) {
            /** @var array<string, \Illuminate\JsonSchema\Types\Type> $properties */
            $properties = $resource::schema($factory);

            $openApi->components->addSchema(class_basename($resource), self::schema($factory->object($properties)->toArray()));
        }
    }

    /**
     * The controllers answer through `$request->persist()`, which hides the
     * resource from Scramble. State each success body from the resource
     * instead, so the export is the same on every install. Status codes stay
     * as Scramble found them.
     *
     * @param  'item'|'list'|'page'|'raw'  $kind
     */
    private static function describeSuccess(Operation $operation, string $kind, string $subject): void
    {
        $content = match ($kind) {
            'item' => ['application/json' => self::object(['data' => self::ref($subject)])],
            'list' => ['application/json' => self::object(['data' => ['type' => 'array', 'items' => self::ref($subject)]])],
            'page' => ['application/json' => self::page(self::ref($subject))],
            'raw' => self::rawBodies()[$subject],
        };

        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && (int) $response->code >= 200 && (int) $response->code < 300 && (int) $response->code !== 204) {
                $response->content = [];
                $response->setDescription(self::describe($kind, $subject));

                foreach ($content as $mediaType => $schema) {
                    $response->setContent($mediaType, self::schema($schema));
                }
            }
        }
    }

    /**
     * The hand-written success bodies, by name: those that are not one
     * resource, a list or a page, and the non-JSON media types.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    private static function rawBodies(): array
    {
        $string = ['type' => 'string'];
        $int = ['type' => 'integer'];

        return [
            'addresses' => ['application/json' => self::page(self::ref(AddressResource::class), [
                'on_file' => ['type' => 'array', 'items' => self::ref(ResolvedAddressResource::class), 'description' => 'Read-only addresses a host keeps on file (`AddressOnFileProvider`), for the purpose asked about.'],
            ])],
            'contact' => [
                'application/json' => self::object(['data' => self::ref(ContactResource::class)]),
                'text/vcard' => ['type' => 'string', 'description' => 'The contact as one vCard 4.0 card (RFC 6350), when the request prefers `text/vcard`.'],
            ],
            'export' => [
                'text/vcard' => ['type' => 'string', 'description' => 'vCard 4.0 (RFC 6350), the default `format`.'],
                'application/vcard+json' => ['type' => 'array', 'items' => ['type' => 'array'], 'description' => 'jCard (RFC 7095), with `format=jcard`.'],
            ],
            'import' => ['application/json' => self::object(['data' => self::object([
                'created' => $int,
                'updated' => $int,
                'skipped' => $int,
                'dropped_properties' => $int,
                'ids' => ['type' => 'array', 'items' => $string],
                'issues' => ['type' => 'array', 'items' => self::object([
                    'card' => $int,
                    'path' => $string,
                    'code' => $string,
                    'field' => ['type' => ['string', 'null']],
                ])],
            ])])],
            'merge' => ['application/json' => self::object([
                'data' => self::ref(ContactResource::class),
                'meta' => self::object(['id_map' => ['type' => 'object', 'additionalProperties' => $string, 'description' => 'Each merged contact, address and contact point id to the survivor\'s.']]),
            ])],
            'erased' => ['application/json' => self::object(['data' => self::object([
                'erased' => ['type' => 'object', 'additionalProperties' => $int, 'description' => 'Book key to the contacts erased in it.'],
            ])])],
            'resolved' => ['application/json' => self::object([
                'data' => ['anyOf' => [self::ref(ResolvedAddressResource::class), ['type' => 'null']], 'description' => 'Null when nothing resolves for the purpose.'],
            ])],
            'subject' => ['application/json' => self::object([
                'data' => self::object([
                    'self' => ['anyOf' => [self::ref(ContactResource::class), ['type' => 'null']]],
                    'contacts' => ['type' => 'array', 'items' => self::ref(ContactResource::class)],
                    'defaults' => ['type' => 'array', 'items' => self::ref(DefaultAddressResource::class)],
                ]),
                'vcard' => ['type' => 'string', 'description' => 'The same data as vCard 4.0.'],
            ])],
        ];
    }

    /**
     * A length-aware page of `$items`, as Laravel's paginator answers.
     *
     * @param  array<string, mixed>  $items
     * @param  array<string, array<string, mixed>>  $extraMeta
     * @return array<string, mixed>
     */
    private static function page(array $items, array $extraMeta = []): array
    {
        $nullableString = ['type' => ['string', 'null']];
        $nullableInt = ['type' => ['integer', 'null']];

        return self::object([
            'data' => ['type' => 'array', 'items' => $items],
            'links' => self::object(['first' => $nullableString, 'last' => $nullableString, 'prev' => $nullableString, 'next' => $nullableString]),
            'meta' => self::object([
                'current_page' => ['type' => 'integer'],
                'from' => $nullableInt,
                'last_page' => ['type' => 'integer'],
                'links' => ['type' => 'array', 'items' => self::object(['url' => $nullableString, 'label' => ['type' => 'string'], 'page' => $nullableInt, 'active' => ['type' => 'boolean']])],
                'path' => $nullableString,
                'per_page' => ['type' => 'integer'],
                'to' => $nullableInt,
                'total' => ['type' => 'integer'],
                ...$extraMeta,
            ]),
        ]);
    }

    /**
     * An object schema whose properties are all required.
     *
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties)];
    }

    /**
     * A reference to a resource's component.
     *
     * @return array{'$ref': string}
     */
    private static function ref(string $resource): array
    {
        return ['$ref' => '#/components/schemas/'.class_basename($resource)];
    }

    /**
     * The success response's description.
     *
     * @param  'item'|'list'|'page'|'raw'  $kind
     */
    private static function describe(string $kind, string $subject): string
    {
        $name = class_basename($subject);

        return match ($kind) {
            'item' => "`{$name}`",
            'list' => "Array of `{$name}`",
            'page' => "A page of `{$name}`",
            'raw' => match ($subject) {
                'addresses' => 'A page of `AddressResource`, with the addresses on file',
                'contact' => '`ContactResource`, or the contact as a vCard',
                'export' => 'The contacts as vCard 4.0 or jCard',
                'import' => 'What the import created, updated and skipped',
                'merge' => 'The surviving `ContactResource`, with the id map',
                'erased' => 'The contacts erased, per book',
                'resolved' => '`ResolvedAddressResource`, or null',
                default => 'The data subject\'s export, as JSON and vCard',
            },
        };
    }

    /**
     * A Scramble schema holding `$json` as it is.
     *
     * @param  array<string, mixed>  $json
     */
    private static function schema(array $json): Schema
    {
        $schema = Schema::fromType(self::raw($json));

        if (! $schema instanceof Schema) {
            throw new LogicException('Scramble made no schema.');
        }

        return $schema;
    }

    /**
     * A JSON Schema written as it is: OpenAPI 3.1 schemas are JSON Schema.
     *
     * @param  array<string, mixed>  $schema
     */
    private static function raw(array $schema): Type
    {
        return new class($schema) extends Type
        {
            /**
             * @param  array<string, mixed>  $schema
             */
            public function __construct(private readonly array $schema)
            {
                parent::__construct('object');
            }

            public function serializeAs31(): mixed
            {
                return $this->schema;
            }

            public function serializeAs32(): mixed
            {
                return $this->schema;
            }
        };
    }

    /**
     * `workbench:openapi {path}`: Scramble's export, made the same on every
     * machine and run. Scramble reads model columns when their tables exist,
     * so it reads a freshly migrated in-memory database rather than the
     * workbench one; the document is then rewritten with its keys sorted, so
     * diffs stay small. `composer client:generate` writes openapi.json with
     * it, and tests/Feature/OpenApiTest.php checks that file is current.
     */
    private function registerOpenApiCommand(): void
    {
        Artisan::command('workbench:openapi {path=openapi.json : Where to write the document}', function (): int {
            /** @var Command $this */
            config([
                'database.connections.openapi' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                    'prefix' => '',
                    'foreign_key_constraints' => true,
                ],
                'database.default' => 'openapi',
            ]);

            DB::purge('openapi');

            if ($this->callSilently('migrate', ['--database' => 'openapi', '--force' => true]) !== Command::SUCCESS) {
                $this->error('The migrations failed.');

                return Command::FAILURE;
            }

            $path = $this->argument('path');

            if (! is_string($path) || $path === '') {
                $this->error('Name the file to write.');

                return Command::FAILURE;
            }

            if ($this->callSilently('scramble:export', ['--path' => $path]) !== Command::SUCCESS) {
                $this->error('The export failed.');

                return Command::FAILURE;
            }

            $document = json_decode((string) file_get_contents($path), flags: JSON_THROW_ON_ERROR);

            if (! $document instanceof stdClass) {
                $this->error('Scramble wrote no document.');

                return Command::FAILURE;
            }

            WorkbenchServiceProvider::dropPathEchoes($document);

            file_put_contents($path, json_encode(WorkbenchServiceProvider::sortKeys($document), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");

            $this->info("Exported Callsheet's OpenAPI document to {$path}");

            return Command::SUCCESS;
        })->purpose("Export the OpenAPI document of Callsheet's JSON API");
    }

    /**
     * A few requests read a path parameter (`{purpose}`) as an input too, so
     * Scramble documents it twice: as a query parameter and as a body field.
     * A client only ever sends it in the path: drop the echoes.
     */
    public static function dropPathEchoes(stdClass $document): void
    {
        $paths = $document->paths ?? null;
        $components = $document->components ?? null;
        $schemas = $components instanceof stdClass ? ($components->schemas ?? null) : null;

        if (! $paths instanceof stdClass) {
            return;
        }

        foreach (get_object_vars($paths) as $item) {
            if (! $item instanceof stdClass) {
                continue;
            }

            foreach (get_object_vars($item) as $operation) {
                if ($operation instanceof stdClass) {
                    self::dropOperationEchoes($operation, $schemas instanceof stdClass ? $schemas : new stdClass);
                }
            }
        }
    }

    /**
     * Drop one operation's echoes of its path parameters, from its query
     * parameters and from the request body component it references.
     */
    private static function dropOperationEchoes(stdClass $operation, stdClass $schemas): void
    {
        $parameters = [];

        foreach (is_array($operation->parameters ?? null) ? $operation->parameters : [] as $parameter) {
            if ($parameter instanceof stdClass && is_string($parameter->name ?? null) && is_string($parameter->in ?? null)) {
                $parameters[] = $parameter;
            }
        }

        $inPath = [];

        foreach ($parameters as $parameter) {
            $name = $parameter->name;

            if ($parameter->in === 'path' && is_string($name)) {
                $inPath[] = $name;
            }
        }

        if ($inPath === []) {
            return;
        }

        $kept = array_values(array_filter($parameters, fn (stdClass $parameter): bool => $parameter->in === 'path' || ! in_array($parameter->name, $inPath, true)));

        if ($kept === []) {
            unset($operation->parameters);
        } else {
            $operation->parameters = $kept;
        }

        $schema = self::requestBodySchema($operation, $schemas);

        if ($schema === null) {
            return;
        }

        if (($schema->properties ?? null) instanceof stdClass) {
            foreach ($inPath as $name) {
                unset($schema->properties->{$name});
            }
        }

        if (is_array($schema->required ?? null)) {
            $schema->required = array_values(array_filter($schema->required, fn (mixed $name): bool => ! in_array($name, $inPath, true)));
        }
    }

    /**
     * The component an operation's JSON request body references, if any.
     */
    private static function requestBodySchema(stdClass $operation, stdClass $schemas): ?stdClass
    {
        $node = $operation;

        foreach (['requestBody', 'content', 'application/json', 'schema'] as $key) {
            $node = $node instanceof stdClass ? ($node->{$key} ?? null) : null;
        }

        $ref = $node instanceof stdClass ? ($node->{'$ref'} ?? null) : null;

        if (! is_string($ref) || ! str_starts_with($ref, '#/components/schemas/')) {
            return null;
        }

        $schema = $schemas->{substr($ref, strlen('#/components/schemas/'))} ?? null;

        return $schema instanceof stdClass ? $schema : null;
    }

    /**
     * Sorts every object's keys, recursively. Objects stay objects (an
     * empty schema is `{}`, never `[]`) and lists keep their order.
     */
    public static function sortKeys(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::sortKeys(...), $value);
        }

        if (! $value instanceof stdClass) {
            return $value;
        }

        $properties = get_object_vars($value);
        ksort($properties, SORT_STRING);
        $sorted = new stdClass;

        foreach ($properties as $key => $item) {
            $sorted->{(string) $key} = self::sortKeys($item);
        }

        return $sorted;
    }
}
