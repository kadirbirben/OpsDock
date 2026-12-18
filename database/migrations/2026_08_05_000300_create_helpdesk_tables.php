<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'manager_id')) {
                $table->foreignId('manager_id')->nullable()->after('department_id')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'ticket_type')) {
                $table->string('ticket_type', 50)->default('incident')->after('ticket_no');
            }
            if (!Schema::hasColumn('tickets', 'category')) {
                $table->string('category')->default('Genel BT')->after('subject');
            }
            if (!Schema::hasColumn('tickets', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('tickets', 'approval_note')) {
                $table->text('approval_note')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('tickets', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approval_note');
            }
        });

        if (!Schema::hasTable('ticket_comments')) {
            Schema::create('ticket_comments', function (Blueprint $table) {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('comment');
                $table->boolean('is_internal')->default(false);
                $table->string('type')->default('comment'); // comment, status_change, assignment, approval
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_comments');
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['category', 'approved_by', 'approval_note', 'approved_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
            $table->dropColumn(['manager_id']);
        });
    }
};
