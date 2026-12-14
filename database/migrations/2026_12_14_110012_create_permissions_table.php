<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module', 100)->index();
            $table->enum('action', ['view', 'create', 'edit', 'delete', 'approve', 'export']);
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->enum('scope', ['platform', 'tenant'])->default('tenant')->index();
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['module', 'action', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
