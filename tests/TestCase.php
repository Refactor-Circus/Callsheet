<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Callsheet\CallsheetServiceProvider;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;
use RefactorCircus\Callsheet\Tests\Fixtures\TeamAddressBookScopes;
use RefactorCircus\Keen\KeenServiceProvider;
use RuntimeException;
use Workbench\App\Models\Organization;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;

abstract class TestCase extends Orchestra
{
    /**
     * The RSA key pair Passport signs and checks access tokens with, made
     * once per process (`passport:keys` writes one to storage/).
     *
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    /**
     * Config applied while the application boots, for wiring decided at
     * boot (routes); set through `rebootWith()`, cleared after each test.
     *
     * @var array<string, mixed>
     */
    private static array $bootConfig = [];

    /**
     * Callsheet with laravel/mcp, laravel/passport and refactor-circus/keen,
     * which a host gets through package discovery. Tests that count queries
     * turn `callsheet.audit.enabled` off.
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PassportServiceProvider::class,
            McpServiceProvider::class,
            KeenServiceProvider::class,
            CallsheetServiceProvider::class,
        ];
    }

    /**
     * Sign the user in as a host's browser is: to the session and to the
     * JSON API's `api` guard (`auth:api`), as Atrium 2.1's page does with
     * Passport's cookie. A named guard signs in to that guard alone.
     *
     * @param  string|null  $guard
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        parent::be($user, $guard);

        if ($guard === null) {
            $this->app?->make(AuthFactory::class)->guard('api')->setUser($user);
        }

        return $this;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

        // Passport's install: the API's `auth:api` guard on the `passport`
        // driver, and the keys `passport:keys` would write.
        $keys = self::passportKeys();

        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);
        $app['config']->set('passport.private_key', $keys['private']);
        $app['config']->set('passport.public_key', $keys['public']);
        $app['config']->set('database.default', 'testing');
        // Surface tests cover behaviour; access tests turn authorization on.
        $app['config']->set('callsheet.authorization', ['enabled' => false]);
        $app['config']->set('callsheet.owners', ['user' => User::class]);
        $app['config']->set('callsheet.scopes', ['team' => Team::class, 'organization' => Organization::class]);
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);

        foreach (self::$bootConfig as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * Boot a fresh application, database included, with this config set
     * before the providers boot.
     *
     * @param  array<string, mixed>  $config
     */
    public function rebootWith(array $config): void
    {
        self::$bootConfig = $config;

        $this->reloadApplication();
        $this->prepareApplication();
    }

    protected function tearDown(): void
    {
        self::$bootConfig = [];

        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareApplication();
    }

    /**
     * Tests make no real HTTP calls, and teams are the address book's
     * shared scopes.
     */
    private function prepareApplication(): void
    {
        Http::preventStrayRequests();

        $this->app?->scoped(AddressBookScopes::class, TeamAddressBookScopes::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        // Laravel's own migrations give the owner tests a real user to attach.
        $this->loadLaravelMigrations();

        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/refactor-circus/keen/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/migrations');
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function passportKeys(): array
    {
        if (self::$passportKeys !== null) {
            return self::$passportKeys;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make an RSA key pair for Passport: '.openssl_error_string());
        }

        return self::$passportKeys = ['private' => $private, 'public' => $details['key']];
    }
}
