<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 191)->unique();
            $table->enum('type', ['shared', 'custom'])->default('custom')->index();
            $table->string('verification_token', 100)->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamp('verified_at')->nullable();
            $table->enum('ssl_status', ['none', 'pending', 'active', 'failed'])->default('none');
            $table->enum('status', ['pending', 'active', 'inactive', 'suspended'])->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('domain_tenant', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['domain_id', 'tenant_id']);
            $table->index(['tenant_id', 'is_primary']);
            $table->index(['domain_id', 'status']);
        });

        Schema::create('tenant_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'tenant_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('primary_color', 20)->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('primary_color');
        });

        Schema::dropIfExists('tenant_user');
        Schema::dropIfExists('domain_tenant');
        Schema::dropIfExists('domains');
    }
};
