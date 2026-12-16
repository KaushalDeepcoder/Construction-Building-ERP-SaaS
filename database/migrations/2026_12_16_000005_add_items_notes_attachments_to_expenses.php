<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('company_id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('expenses', 'items')) {
                    $table->json('items')->nullable()->after('notes');
                }
                if (! Schema::hasColumn('expenses', 'note_lines')) {
                    $table->json('note_lines')->nullable()->after('items');
                }
                if (! Schema::hasColumn('expenses', 'attachments')) {
                    $table->json('attachments')->nullable()->after('note_lines');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
                foreach (['attachments', 'note_lines', 'items'] as $col) {
                    if (Schema::hasColumn('expenses', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
