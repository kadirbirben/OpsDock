<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("processed_inbox_messages", function (Blueprint $table) {
            $table->id();
            $table->string("message_id")->unique()->index();
            $table->unsignedBigInteger("ticket_id")->nullable()->index();
            $table->string("ticket_no")->nullable();
            $table->string("sender_email")->nullable();
            $table->string("subject")->nullable();
            $table->string("action");
            $table->text("details")->nullable();
            $table->timestamp("received_at")->nullable();
            $table->timestamp("processed_at")->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("processed_inbox_messages");
    }
};
