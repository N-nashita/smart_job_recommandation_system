<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('recruiters', 'is_admin')) {
            Schema::table('recruiters', function (Blueprint $t) {
                $t->boolean('is_admin')->default(false)->after('verification_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('recruiters', 'is_admin')) {
            Schema::table('recruiters', function (Blueprint $t) {
                $t->dropColumn('is_admin');
            });
        }
    }
};
