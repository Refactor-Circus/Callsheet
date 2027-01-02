<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\DomainServiceProvider;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;
use RefactorCircus\Callsheet\Support\Authorization\CallsheetAbilities;
use RefactorCircus\Keen\Audit\AuditHooks;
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
            ->authorization()
            ->feature('api', config: 'routes.enabled', default: true)
            ->feature('mcp', config: 'mcp.web.enabled', default: true)
            ->feature('history.api', config: 'keen.history.routes', default: false, strict: true)
            ->feature('history.mcp', config: 'keen.history.mcp', default: false, strict: true)
            ->feature('cortex', config: 'cortex.enabled', default: true, everyone: true)
            ->feature('vcard', config: 'vcard.enabled', default: false, strict: true)
            ->feature('keen', config: 'audit.enabled', default: true, everyone: true)
            ->feature('spotlight', config: 'spotlight.enabled', default: true);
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
        $this->registerHistoryRoute();
        $this->registerAuditHooks();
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
     * Each model's fields whose values are personal data, kept out of Keen's
     * log while `callsheet.audit.pii` is `redact` (the default). Keen 4
     * scopes them to entries about that model (its snapshots, and the
     * `changes` and `context` of entries whose subject it is), so another
     * package's field of the same name stays readable.
     *
     * @var array<class-string<Model>, list<string>>
     */
    public const array REDACTED_FIELDS = [
        ContactModel::class => [
            'full_name', 'honorific_prefix', 'given_name', 'additional_name', 'family_name', 'honorific_suffix', 'nickname',
            'organization', 'organization_unit', 'job_title', 'note',
        ],
        AddressModel::class => [
            'address_line1', 'address_line2', 'address_line3', 'dependent_locality', 'postal_code', 'sorting_code',
            'organization', 'recipient', 'latitude', 'longitude', 'verification_suggestion',
        ],
        ContactPointModel::class => ['value', 'raw_value', 'comparison_key'],
    ];

    /**
     * How Keen's audit log names Callsheet's records, without personal
     * data, and which fields it never records. Only while Callsheet audits,
     * known once every provider booted.
     */
    private function registerAuditHooks(): void
    {
        $this->app->booted(function (): void {
            if (! Keen::mayAudit($this->package())) {
                return;
            }

            $hooks = $this->app->make(AuditHooks::class)
                ->label(ContactModel::class, fn (ContactModel $contact): string => $contact->label ?? $contact->kind->value.' '.substr($contact->id, -6))
                ->label(AddressModel::class, fn (AddressModel $address): string => ($address->label ?? $address->purposeList()[0] ?? 'address').' ('.$address->country_code.')')
                ->label(ContactPointModel::class, fn (ContactPointModel $point): string => $point->label ?? $point->kind->value.' '.substr($point->id, -6))
                ->label(DefaultAddressModel::class, fn (DefaultAddressModel $default): string => $default->purpose.' default');

            if (config('callsheet.audit.pii', 'redact') !== 'redact') {
                return;
            }

            foreach (self::REDACTED_FIELDS as $model => $fields) {
                $hooks->redactFor($model, ...$fields);
            }
        });
    }

    /**
     * Callsheet's history, `GET {prefix}/history` (`callsheet.history.index`),
     * in its own API group while `callsheet.keen.history.routes` is `true`.
     */
    private function registerHistoryRoute(): void
    {
        $this->loadApiRoutesFrom(static function (): void {
            Keen::historyRoutes('callsheet');
        });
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
