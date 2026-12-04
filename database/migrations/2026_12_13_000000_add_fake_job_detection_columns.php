<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fake job detection risk columns on job_posts
        Schema::table('job_posts', function (Blueprint $t) {
            if (! Schema::hasColumn('job_posts', 'risk_score')) {
                $t->unsignedTinyInteger('risk_score')->nullable()->after('is_suspicious');
            }
            if (! Schema::hasColumn('job_posts', 'risk_level')) {
                $t->enum('risk_level', ['low', 'medium', 'high'])->nullable()->after('risk_score');
            }
            if (! Schema::hasColumn('job_posts', 'risk_reasons')) {
                $t->json('risk_reasons')->nullable()->after('risk_level');
            }
            if (! Schema::hasColumn('job_posts', 'review_status')) {
                $t->enum('review_status', ['pending', 'approved', 'rejected'])->default('approved')->after('risk_reasons');
            }
            if (! Schema::hasColumn('job_posts', 'model_version')) {
                $t->string('model_version')->nullable()->after('review_status');
            }
            if (! Schema::hasColumn('job_posts', 'checked_at')) {
                $t->timestamp('checked_at')->nullable()->after('model_version');
            }
        });

        // Job reports table (candidate reports suspicious jobs)
        Schema::create('job_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_post_id')->constrained('job_posts')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->enum('reason', ['asked_for_money', 'fake_company', 'wrong_info', 'other'])->default('other');
            $t->text('note')->nullable();
            $t->enum('status', ['pending', 'confirmed', 'dismissed'])->default('pending');
            $t->timestamp('reviewed_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('recruiters')->nullOnDelete();
            $t->unique(['job_post_id', 'user_id']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_reports');

        Schema::table('job_posts', function (Blueprint $t) {
            $columns = ['risk_score', 'risk_level', 'risk_reasons',
                        'review_status', 'model_version', 'checked_at'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('job_posts', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};
