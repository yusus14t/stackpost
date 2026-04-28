<?php

namespace App\Installer\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Modules\AdminPlans\Models\AdminPlan;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AdminUser\Support\PersonalTeamProvisioner;
use Modules\AppAffiliate\Support\AffiliateService;
use Modules\AppPayments\Support\UserPlanTransitionService;
use Throwable;

class InstallerService
{
    public function __construct(
        protected InstallerState $state,
        protected EnvFileManager $envFileManager,
        protected OptionStore $optionStore,
        protected PersonalTeamProvisioner $teamProvisioner,
        protected AffiliateService $affiliateService,
        protected UserPlanTransitionService $userPlanTransitions,
    ) {}

    public function install(array $data, Request $request): User
    {
        if (! $this->state->allRequirementsPass()) {
            throw ValidationException::withMessages([
                'installer' => __('The server does not meet the installer requirements. Resolve the failed checks and try again.'),
            ]);
        }

        $appKey = $this->generateAppKey();
        $originalEnv = File::exists(base_path('.env')) ? File::get(base_path('.env')) : null;

        try {
            $this->configureRuntimeDatabase($data);
            $this->ensureFreshDatabase();

            Artisan::call('migrate', [
                '--database' => 'mysql',
                '--force' => true,
                '--no-interaction' => true,
            ]);
            $this->seedDefaults();

            $user = $this->createAdministrator($data);
            $this->assignAdministratorPlan($user);
            $this->storeOptions($data);
            $this->writeEnvironment($data, $request, $appKey, true);

            return $user;
        } catch (Throwable $exception) {
            $this->restoreEnvironment($originalEnv);

            throw $exception;
        }
    }

    protected function writeEnvironment(array $data, Request $request, string $appKey, bool $installed): void
    {
        $title = trim((string) $data['website_title']);
        $basePath = '/'.trim((string) $request->getBaseUrl(), '/');
        $sessionPath = $basePath !== '/' ? $basePath : '/';
        $sessionCookie = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $title) ?: 'application').'_session';
        $appUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

        $env = [
            'APP_NAME' => $title,
            'APP_URL' => $appUrl !== '' ? $appUrl : 'http://127.0.0.1',
            'APP_KEY' => $appKey,
            'APP_TIMEZONE' => (string) $data['admin_timezone'],
            'APP_INSTALLED' => $installed ? 'true' : 'false',
            'SITE_TITLE' => $title,
            'SITE_DESCRIPTION' => (string) ($data['website_description'] ?? ''),
            'SITE_KEYWORDS' => (string) ($data['website_keywords'] ?? ''),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) ($data['db_host'] ?? ''),
            'DB_PORT' => (string) ($data['db_port'] ?? ''),
            'DB_DATABASE' => (string) ($data['db_database'] ?? ''),
            'DB_USERNAME' => (string) ($data['db_username'] ?? ''),
            'DB_PASSWORD' => (string) ($data['db_password'] ?? ''),
            'SESSION_DRIVER' => $installed ? (string) config('installer.final_session_driver', 'database') : 'file',
            'SESSION_PATH' => $sessionPath,
            'SESSION_COOKIE' => $sessionCookie,
            'SESSION_SECURE_COOKIE' => $request->isSecure() ? 'true' : 'false',
            'CACHE_STORE' => $installed ? (string) config('installer.final_cache_store', 'database') : 'file',
            'QUEUE_CONNECTION' => $installed ? (string) config('installer.final_queue_connection', 'database') : 'sync',
        ];

        $this->envFileManager->write($env);
    }

    protected function generateAppKey(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }

    protected function restoreEnvironment(?string $contents): void
    {
        $path = base_path('.env');

        if ($contents === null) {
            if (File::exists($path)) {
                File::delete($path);
            }

            return;
        }

        File::put($path, $contents);
    }

    protected function configureRuntimeDatabase(array $data): void
    {
        $connectionName = 'mysql';
        $database = (string) ($data['db_database'] ?? '');
        $username = (string) ($data['db_username'] ?? '');
        $password = (string) ($data['db_password'] ?? '');
        $host = (string) ($data['db_host'] ?? '');
        $port = (string) ($data['db_port'] ?? '');
        $config = [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
            'unix_socket' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ];

        $this->setRuntimeEnvironment('DB_CONNECTION', $connectionName);
        $this->setRuntimeEnvironment('DB_HOST', $host);
        $this->setRuntimeEnvironment('DB_PORT', $port);
        $this->setRuntimeEnvironment('DB_DATABASE', $database);
        $this->setRuntimeEnvironment('DB_USERNAME', $username);
        $this->setRuntimeEnvironment('DB_PASSWORD', $password);

        Config::set('database.default', $connectionName);
        Config::set('database.connections.'.$connectionName, $config);
        DB::setDefaultConnection($connectionName);
        DB::purge($connectionName);
        DB::reconnect($connectionName);
    }

    protected function ensureFreshDatabase(): void
    {
        $tables = DB::select('SHOW TABLES');

        if ($tables !== []) {
            throw ValidationException::withMessages([
                'installer' => __('The selected database is not empty. Use a fresh database or remove all existing tables before running the installer again.'),
            ]);
        }
    }

    protected function createAdministrator(array $data): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => strtolower((string) $data['admin_email'])],
            [
                'name' => (string) $data['admin_name'],
                'username' => strtolower((string) $data['admin_username']),
                'email' => strtolower((string) $data['admin_email']),
                'email_verified_at' => now(),
                'timezone' => (string) $data['admin_timezone'],
                'is_super_admin' => true,
                'password' => (string) $data['admin_password'],
            ]
        );

        $this->affiliateService->ensureReferralCode($user);
        $this->affiliateService->ensureProfile($user);
        $this->teamProvisioner->ensureForUser($user);

        return $user;
    }

    protected function assignAdministratorPlan(User $user): void
    {
        $planSlug = trim((string) config('installer.admin_plan_slug', ''));

        if ($planSlug === '') {
            return;
        }

        $plan = AdminPlan::query()
            ->where('slug', $planSlug)
            ->where('status', true)
            ->first();

        if (! $plan instanceof AdminPlan) {
            return;
        }

        $this->userPlanTransitions->applyPurchasedPlan($user, $plan);
    }

    protected function seedDefaults(): void
    {
        foreach ((array) config('installer.default_seeders', []) as $seederClass) {
            Artisan::call('db:seed', [
                '--class' => $seederClass,
                '--database' => 'mysql',
                '--force' => true,
                '--no-interaction' => true,
            ]);
        }
    }

    protected function setRuntimeEnvironment(string $key, ?string $value): void
    {
        $normalized = $value ?? '';

        putenv($key.'='.$normalized);
        $_ENV[$key] = $normalized;
        $_SERVER[$key] = $normalized;
    }

    protected function storeOptions(array $data): void
    {
        $this->optionStore->set('website_title', (string) $data['website_title']);
        $this->optionStore->set('website_description', (string) ($data['website_description'] ?? ''));
        $this->optionStore->set('website_keyword', (string) ($data['website_keywords'] ?? ''));
        $this->optionStore->set('contact_company_name', (string) $data['website_title']);
        $this->optionStore->set('contact_email', (string) $data['admin_email']);
        $this->optionStore->set('app_timezone', (string) $data['admin_timezone']);
        $this->optionStore->set('installer_completed_at', Carbon::now()->toIso8601String());
    }
}
