<?php

namespace App\Jobs;

use App\Models\OnboardingSession;
use App\Models\Tenant;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ProvisionTenantJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public $sessionId;

    public $tries = 3;
    public $timeout = 120;

    public function __construct($sessionId)
    {
        $this->sessionId = $sessionId;
    }

    public function handle()
    {
        $session = OnboardingSession::find($this->sessionId);
        if (!$session) {
            return;
        }

        // Idempotency: if a tenant already exists for this subdomain, mark session complete
        $sub = $session->subdomain;
        if (Tenant::where('subdomain', $sub)->exists()) {
            $session->update(['status' => 'completed']);
            return;
        }

        // Basic tenant DB name (make unique safe)
        $dbName = 'tenant_' . Str::slug($sub) . '_' . Str::random(6);

        DB::beginTransaction();
        try {
            // 1) Create tenant record in landlord DB (pending)
            $tenant = Tenant::create([
                'name' => $session->company_name,
                'subdomain' => $sub,
                'db_database' => $dbName,
                'db_username' => env('TENANT_DB_USER', env('DB_USERNAME')),
                'db_password' => env('TENANT_DB_PASSWORD', env('DB_PASSWORD')),
                'status' => 'pending',
                'meta' => [
                    'admin_email' => $session->email,
                    'billing' => [
                        'name' => $session->billing_name,
                        'address' => $session->billing_address,
                        'country' => $session->billing_country,
                        'phone' => $session->billing_phone,
                    ],
                ],
            ]);

            // 2) Create the tenant database (assumes the landlord user has permissions)
            $createSql = "CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            DB::statement($createSql);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Provisioning failed at DB creation: ".$e->getMessage());
            $session->update(['status' => 'failed']);
            if (isset($tenant)) $tenant->update(['status'=>'failed']);
            throw $e;
        }

        // 3) Configure dynamic tenant DB connection
        $tenantDbConfig = [
            'driver' => 'mysql',
            'host' => env('DB_HOST'),
            'port' => env('DB_PORT', 3306),
            'database' => $dbName,
            'username' => env('TENANT_DB_USER', env('DB_USERNAME')),
            'password' => env('TENANT_DB_PASSWORD', env('DB_PASSWORD')),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ];
        config(['database.connections.tenant' => $tenantDbConfig]);
        // Reset DB connection pool
        DB::purge('tenant');

        // 4) Run migrations on tenant connection
        try {
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => '/database/migrations/tenant', // optional path for tenant migrations
                '--force' => true
            ]);
        } catch (Exception $e) {
            Log::error("Tenant migrations failed: ".$e->getMessage());
            $tenant->update(['status' => 'failed']);
            $session->update(['status' => 'failed']);
            throw $e;
        }

        // 5) Seed initial user in tenant DB
        try {
            // Using DB facade to insert into tenant connection
            $passwordHash = $session->password_hash;
            // create users table entry. Adjust columns based on your tenants' users table.
            DB::connection('tenant')->table('users')->insert([
                'name' => $session->full_name,
                'email' => $session->email,
                'password' => $passwordHash,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // mark success
            $tenant->update(['status' => 'active']);
            $session->update(['status' => 'completed']);

            // Optionally send email here (not implemented)
        } catch (Exception $e) {
            Log::error("Seeding tenant user failed: ".$e->getMessage());
            $tenant->update(['status' => 'failed']);
            $session->update(['status' => 'failed']);
            throw $e;
        }
    }
}
