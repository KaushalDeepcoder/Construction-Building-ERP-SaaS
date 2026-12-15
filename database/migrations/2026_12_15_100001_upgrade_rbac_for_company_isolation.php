<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Upgrade roles table for company-level isolation & status
        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('roles', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('is_system');
            }
            if (! Schema::hasColumn('roles', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
        });

        // Backfill company_id for any existing tenant roles using default company
        $roles = DB::table('roles')->whereNull('company_id')->whereNotNull('tenant_id')->get();
        foreach ($roles as $role) {
            $companyId = DB::table('companies')
                ->where('tenant_id', $role->tenant_id)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->value('id');

            if ($companyId) {
                DB::table('roles')->where('id', $role->id)->update(['company_id' => $companyId]);
            }
        }

        Schema::table('roles', function (Blueprint $table) {
            // Ensure tenant_id has its own index before dropping composite unique
            $table->index('tenant_id', 'roles_tenant_id_idx');
            $table->dropUnique('roles_tenant_id_slug_unique');
            $table->unique(['company_id', 'slug'], 'roles_company_id_slug_unique');
            $table->index(['company_id', 'status'], 'roles_company_id_status_idx');
        });

        // 2. Widen permissions.action so all ERP actions (reject, assign_permissions, etc.) are supported
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE permissions MODIFY COLUMN action VARCHAR(50) NOT NULL");
        } else {
            Schema::table('permissions', function (Blueprint $table) {
                $table->string('action', 50)->change();
            });
        }

        // 3. Upgrade user_roles table for company-scoped multi-role assignments
        Schema::table('user_roles', function (Blueprint $table) {
            if (! Schema::hasColumn('user_roles', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->cascadeOnDelete();
            }
        });

        $userRoles = DB::table('user_roles')->whereNull('company_id')->get();
        foreach ($userRoles as $ur) {
            $companyId = DB::table('roles')->where('id', $ur->role_id)->value('company_id');
            if (! $companyId && $ur->tenant_id) {
                $companyId = DB::table('companies')
                    ->where('tenant_id', $ur->tenant_id)
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->value('id');
            }
            if ($companyId) {
                DB::table('user_roles')->where('id', $ur->id)->update(['company_id' => $companyId]);
            }
        }

        Schema::table('user_roles', function (Blueprint $table) {
            $table->index('user_id', 'user_roles_user_id_idx');
            $table->dropUnique('user_roles_user_id_role_id_unique');
            $table->unique(['company_id', 'user_id', 'role_id'], 'user_roles_company_user_role_unique');
            $table->index(['company_id', 'user_id'], 'user_roles_company_user_idx');
        });

        // 4. Create warehouse_user table for store/warehouse-level user access
        if (! Schema::hasTable('warehouse_user')) {
            Schema::create('warehouse_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['warehouse_id', 'user_id']);
                $table->index(['company_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_user');

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropIndex('user_roles_company_user_idx');
            $table->dropUnique('user_roles_company_user_role_unique');
            $table->unique(['user_id', 'role_id'], 'user_roles_user_id_role_id_unique');
            $table->dropIndex('user_roles_user_id_idx');
            if (Schema::hasColumn('user_roles', 'company_id')) {
                $table->dropConstrainedForeignId('company_id');
            }
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex('roles_company_id_status_idx');
            $table->dropUnique('roles_company_id_slug_unique');
            $table->unique(['tenant_id', 'slug'], 'roles_tenant_id_slug_unique');
            $table->dropIndex('roles_tenant_id_idx');
            if (Schema::hasColumn('roles', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('roles', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('roles', 'company_id')) {
                $table->dropConstrainedForeignId('company_id');
            }
        });
    }
};
