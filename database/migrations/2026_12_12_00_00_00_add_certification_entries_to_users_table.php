<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'certification_entries')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('certification_entries')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'certification_entries')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('certification_entries');
            });
        }
    }
};
