<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'target_department_id')) {
                $table->foreignId('target_department_id')->nullable()->after('department_id')->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('tickets', 'approval_stage')) {
                $table->integer('approval_stage')->default(1)->after('approval_status');
            }
            if (!Schema::hasColumn('tickets', 'target_approval_token')) {
                $table->string('target_approval_token', 60)->nullable()->after('approval_token');
            }
            if (!Schema::hasColumn('tickets', 'target_approved_by')) {
                $table->foreignId('target_approved_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('tickets', 'target_approved_at')) {
                $table->timestamp('target_approved_at')->nullable()->after('approved_at');
            }
            if (!Schema::hasColumn('tickets', 'target_approval_note')) {
                $table->text('target_approval_note')->nullable()->after('approval_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'target_department_id')) {
                $table->dropForeign(['target_department_id']);
                $table->dropColumn('target_department_id');
            }
            if (Schema::hasColumn('tickets', 'approval_stage')) {
                $table->dropColumn('approval_stage');
            }
            if (Schema::hasColumn('tickets', 'target_approval_token')) {
                $table->dropColumn('target_approval_token');
            }
            if (Schema::hasColumn('tickets', 'target_approved_by')) {
                $table->dropForeign(['target_approved_by']);
                $table->dropColumn('target_approved_by');
            }
            if (Schema::hasColumn('tickets', 'target_approved_at')) {
                $table->dropColumn('target_approved_at');
            }
            if (Schema::hasColumn('tickets', 'target_approval_note')) {
                $table->dropColumn('target_approval_note');
            }
        });
    }
};
