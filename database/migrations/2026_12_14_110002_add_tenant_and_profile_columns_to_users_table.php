<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->boolean('is_super_admin')
                ->default(false)
                ->after('tenant_id')
                ->index();
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('avatar_path', 255)->nullable()->after('phone');
            $table->enum('status', ['active', 'inactive', 'suspended'])
                ->default('active')
                ->after('avatar_path')
                ->index();
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn([
                'is_super_admin',
                'phone',
                'avatar_path',
                'status',
                'last_login_at',
                'deleted_at',
            ]);
        });
    }
};
