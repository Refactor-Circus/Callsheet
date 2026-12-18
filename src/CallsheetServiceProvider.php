<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Callsheet\Domains\DomainServiceProvider;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;
use RefactorCircus\Callsheet\Support\Authorization\CallsheetAbilities;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Keystone\Support\PackageServiceProvider;

class CallsheetServiceProvider extends PackageServiceProvider
{
    /**
     * Callsheet authorizes every call through the Gate unless an
     * application turns `callsheet.authorization.enabled` off.
     */
    protected function definition(): Package
    {
        return Package::make('callsheet', __NAMESPACE__)
            ->label('Callsheet')
            ->server(CallsheetServer::class)
            ->authorization();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/callsheet.php', 'callsheet');

        $this->registerPackage();

        $this->app->register(DomainServiceProvider::class);

        $this->app->singleton(Callsheet::class);
    }

    public function boot(): void
    {
        CallsheetAbilities::define($this->app->make(Abilities::class));

        $this->registerHistoryRule();
        $this->registerPolicies();
        $this->registerMcpServer();
        $this->registerNotFoundResponses();

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'callsheet');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/callsheet.php' => config_path('callsheet.php'),
        ], ['callsheet', 'callsheet-config']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/callsheet'),
        ], ['callsheet', 'callsheet-lang']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['callsheet', 'callsheet-migrations']);
    }

    /**
     * Who may read Callsheet's history, which Keen serves: one record's
     * history needs `view` on it (`viewAny` on its class once it is gone),
     * the whole history the callsheet.audit.view ability. Guests are
     * refused; with authorization off every signed-in user may read it.
     */
    private function registerHistoryRule(): void
    {
        Keen::authorizeHistory('callsheet', static function (?Authenticatable $user, Model|string|null $subject): bool {
            if ($user === null) {
                return false;
            }

            if (! app(PackageRegistry::class)->get('callsheet')->authorizes()) {
                return true;
            }

            if ($subject === null) {
                return app(Permissions::class)->allows($user, 'callsheet.audit.view');
            }

            return Gate::forUser($user)->allows($subject instanceof Model ? 'view' : 'viewAny', $subject);
        });
    }
}
