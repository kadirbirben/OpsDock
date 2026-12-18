<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Users Tablosu İndeksleri
        Schema::table('users', function (Blueprint $table) {
            $table->index('department_id', 'idx_users_dept_id');
            $table->index('manager_id', 'idx_users_manager_id');
            $table->index('status', 'idx_users_status');
        });

        // 2. Departments Tablosu İndeksleri
        Schema::table('departments', function (Blueprint $table) {
            $table->index('is_active', 'idx_departments_is_active');
            $table->index('manager_id', 'idx_departments_manager_id');
        });

        // 3. Tickets Tablosu İndeksleri
        Schema::table('tickets', function (Blueprint $table) {
            $table->index('requester_id', 'idx_tickets_requester_id');
            $table->index('assigned_to', 'idx_tickets_assigned_to');
            $table->index('department_id', 'idx_tickets_dept_id');
            $table->index('created_at', 'idx_tickets_created_at');
        });

        // 4. Ticket Comments İndeksleri
        Schema::table('ticket_comments', function (Blueprint $table) {
            $table->index('ticket_id', 'idx_comments_ticket_id');
            $table->index('user_id', 'idx_comments_user_id');
        });

        // 5. Ticket Attachments İndeksleri
        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->index('ticket_id', 'idx_attachments_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_dept_id');
            $table->dropIndex('idx_users_manager_id');
            $table->dropIndex('idx_users_status');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropIndex('idx_departments_is_active');
            $table->dropIndex('idx_departments_manager_id');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tickets_requester_id');
            $table->dropIndex('idx_tickets_assigned_to');
            $table->dropIndex('idx_tickets_dept_id');
            $table->dropIndex('idx_tickets_created_at');
        });

        Schema::table('ticket_comments', function (Blueprint $table) {
            $table->dropIndex('idx_comments_ticket_id');
            $table->dropIndex('idx_comments_user_id');
        });

        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->dropIndex('idx_attachments_ticket_id');
        });
    }
};
