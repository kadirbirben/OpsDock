<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_name', 150)->nullable()->index();
                $table->string('ip_address', 45)->nullable()->index();
                $table->text('user_agent')->nullable();
                $table->string('category', 50)->index(); // auth, ticket, user, department, ldap, mail, security, system
                $table->string('action', 100)->index(); // auth.login_success, ticket.created, user.updated, etc.
                $table->string('severity', 30)->default('info')->index();
                $table->string('model_type')->nullable();
                $table->unsignedBigInteger('model_id')->nullable()->index();
                $table->text('description');
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->boolean('is_suspicious')->default(false)->index();
                $table->timestamps();

                $table->index(['category', 'created_at']);
                $table->index(['severity', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
