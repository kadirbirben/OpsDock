<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'resolution_summary')) {
                $table->text('resolution_summary')->nullable()->after('closed_at');
            }
            if (!Schema::hasColumn('tickets', 'satisfaction_rating')) {
                $table->unsignedTinyInteger('satisfaction_rating')->nullable()->after('resolution_summary');
            }
            if (!Schema::hasColumn('tickets', 'satisfaction_comment')) {
                $table->text('satisfaction_comment')->nullable()->after('satisfaction_rating');
            }
        });

        if (!Schema::hasTable('ticket_attachments')) {
            Schema::create('ticket_attachments', function (Blueprint $table) {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('filename');
                $table->string('file_path');
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['resolution_summary', 'satisfaction_rating', 'satisfaction_comment']);
        });
    }
};
