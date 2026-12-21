<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\CallsheetServiceProvider;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Testing\Arch;

const CALLSHEET_DOMAINS = __DIR__.'/../src/Domains';

/**
 * Every PHP file under src/.
 *
 * @return list<string>
 */
function sourceFiles(): array
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src', FilesystemIterator::SKIP_DOTS));

    return array_values(array_filter(
        array_map(fn (SplFileInfo $file): string => str_replace('\\', '/', (string) realpath($file->getPathname())), iterator_to_array($files)),
        fn (string $path): bool => str_ends_with($path, '.php'),
    ));
}

arch()->preset()->php();

arch()->preset()->security();

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('RefactorCircus\Callsheet')
    ->toUseStrictTypes();

arch()->preset()->refactorCircus();

// Callsheet consumes Keystone and Keen only. Roster, Guardian, Polycart and
// Impex integrate through host glue and the documented contracts; Atrium and
// the OpenAPI client come with their own spec.
arch('the package names no sibling it does not depend on')
    ->expect('RefactorCircus\Callsheet')
    ->not->toUse(['RefactorCircus\Atrium', 'RefactorCircus\Roster', 'RefactorCircus\Guardian', 'RefactorCircus\Polycart', 'RefactorCircus\Impex', 'RefactorCircus\Cortex', 'Dedoc\Scramble']);

arch('Keen is reached only from the service provider, the MCP server and events')
    ->expect('RefactorCircus\Callsheet')
    ->not->toUse('RefactorCircus\Keen')
    ->ignoring([CallsheetServiceProvider::class, CallsheetServer::class, ...Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Events')]);

arch('the address library is reached only through its adapters')
    ->expect('RefactorCircus\Callsheet')
    ->not->toUse('CommerceGuys\Addressing')
    ->ignoring('RefactorCircus\Callsheet\Support\Addressing');

arch('the phone library is reached only through its adapter')
    ->expect('RefactorCircus\Callsheet')
    ->not->toUse('libphonenumber')
    ->ignoring('RefactorCircus\Callsheet\Support\PhoneNumbers');

arch('the vCard library is reached only through its adapters')
    ->expect('RefactorCircus\Callsheet')
    ->not->toUse('Sabre\VObject')
    ->ignoring('RefactorCircus\Callsheet\Support\VCard');

arch('actions are final, run through execute() and keep handle() protected')
    ->expect(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Actions'))
    ->classes()
    ->toBeFinal()
    ->toHaveSuffix('Action')
    ->toHaveMethod('execute')
    ->not->toHavePublicMethodsBesides(['execute', '__construct']);

arch('action input validates itself')
    ->expect(fn (): array => Arch::dataWithoutRules(Arch::domainClasses('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Data')))
    ->toBeEmpty();

arch('data, events, policies, resources and requests are named for what they are')
    ->expect(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Data'))->toHaveSuffix('Data')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Events'))->toHaveSuffix('Event')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Policies'))->toHaveSuffix('Policy')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Resources'))->toHaveSuffix('Resource')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Http\Requests'))->toHaveSuffix('Request')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Mcp\Requests'))->toHaveSuffix('McpRequest')
    ->and(Arch::domainNamespaces('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Mcp\Tools'))->toHaveSuffix('Tool');

arch('domain models are named for their entity and end in Model')
    ->expect(array_map(
        fn (string $domain): string => 'RefactorCircus\\Callsheet\\Domains\\'.basename($domain).'\Models',
        (array) glob(CALLSHEET_DOMAINS.'/*/Models', GLOB_ONLYDIR),
    ))
    ->toHaveSuffix('Model');

arch('every use case is reachable from the JSON API and MCP')
    ->expect(fn (): array => parityGaps())
    ->toBeEmpty();

arch('every action dispatches a starting and a finished event')
    ->expect(fn (): array => Arch::actionEventGaps(CALLSHEET_DOMAINS.'/*/Actions/*.php'))
    ->toBeEmpty();

arch('actions write inside a transaction')
    ->expect(fn (): array => Arch::writesOutsideTransactions(CALLSHEET_DOMAINS.'/*/Actions/*.php'))
    ->toBeEmpty();

arch('every model fires an event for every lifecycle hook')
    ->expect(fn (): array => Arch::modelEventGaps(Arch::domainClasses('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Models')))
    ->toBeEmpty();

arch('every model has a policy in the config')
    ->expect(fn (): array => Arch::modelsWithoutPolicies(
        Arch::domainClasses('RefactorCircus\Callsheet', CALLSHEET_DOMAINS, 'Models'),
        (require __DIR__.'/../config/callsheet.php')['policies'],
    ))
    ->toBeEmpty();

arch('requests build their Data from what they validated')
    ->expect(fn (): array => array_values(array_filter(
        [...(array) glob(CALLSHEET_DOMAINS.'/*/Http/Requests/*.php'), ...(array) glob(CALLSHEET_DOMAINS.'/*/Mcp/Requests/*.php')],
        fn (string $path): bool => str_contains((string) file_get_contents($path), 'Data::from('),
    )))
    ->toBeEmpty();

arch('every MCP request has a tool on the server')
    ->expect(function (): array {
        $handled = array_map(function (string $tool): string {
            $type = (new ReflectionMethod($tool, 'handle'))->getParameters()[0]->getType();

            return $type instanceof ReflectionNamedType ? class_basename($type->getName()) : '';
        }, CallsheetServer::TOOLS);

        return array_values(array_filter(
            array_map(fn (string $path): string => basename($path, '.php'), (array) glob(CALLSHEET_DOMAINS.'/*/Mcp/Requests/*McpRequest.php')),
            fn (string $request): bool => ! in_array($request, $handled, true),
        ));
    })
    ->toBeEmpty();

arch('tables are named through Tables, never as literals')
    ->expect(fn (): array => Arch::literalTableNames(
        [...array_values(array_filter(sourceFiles(), fn (string $path): bool => ! str_ends_with(str_replace('\\', '/', $path), 'Support/Tables.php'))), ...(array) glob(__DIR__.'/../database/migrations/*.php')],
        array_values(Tables::DEFAULTS),
    ))
    ->toBeEmpty();

// AC 22: a contact point's verification is recorded by one action, so every
// write is evented and audited the same way.
arch('only RecordContactPointVerificationAction writes contact-point verification')
    ->expect(fn (): array => array_values(array_filter(
        sourceFiles(),
        function (string $path): bool {
            if (str_ends_with($path, 'RecordContactPointVerificationAction.php') || preg_match('#/Domains/Address/|/(Models|Data|Resources)/#', $path) === 1) {
                return false;
            }

            $source = (string) file_get_contents($path);

            return preg_match('/->verification_source\s*=(?![=>])|[\'"]verification_source[\'"]\s*=>|->verified_at\s*=(?![=>])|[\'"]verified_at[\'"]\s*=>/', $source) === 1;
        },
    )))
    ->toBeEmpty();
