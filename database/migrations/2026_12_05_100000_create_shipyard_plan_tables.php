<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipyard_maps', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 30)->default('site'); // 'site' | 'floor'
            $table->unsignedBigInteger('parent_building_item_id')->nullable()->index();
            $table->integer('floor_order')->default(0);
            $table->string('image_path', 500);
            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('shipyard_map_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_id')->constrained('shipyard_maps')->cascadeOnDelete();
            $table->string('type', 30)->index(); // camera, switch, pole, building, p2p, ap, rack, other
            $table->string('name', 150);
            $table->string('code', 80)->nullable()->index();
            $table->decimal('x_percent', 7, 3);
            $table->decimal('y_percent', 7, 3);
            $table->unsignedBigInteger('parent_item_id')->nullable()->index();
            $table->string('ip_address', 64)->nullable()->index();
            $table->string('mac_address', 64)->nullable();
            $table->string('model_info', 150)->nullable();
            $table->string('port_info', 100)->nullable();
            $table->string('zabbix_host_id', 64)->nullable()->index();
            $table->string('zabbix_host_name', 150)->nullable();
            $table->string('zabbix_status', 20)->default('unknown')->index(); // online, offline, unknown
            $table->timestamp('zabbix_last_checked_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('shipyard_map_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_id')->constrained('shipyard_maps')->cascadeOnDelete();
            $table->foreignId('from_item_id')->constrained('shipyard_map_items')->cascadeOnDelete();
            $table->foreignId('to_item_id')->constrained('shipyard_map_items')->cascadeOnDelete();
            $table->string('link_type', 30)->default('utp'); // fiber, utp, p2p, power
            $table->string('label', 120)->nullable();
            $table->string('color', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipyard_map_links');
        Schema::dropIfExists('shipyard_map_items');
        Schema::dropIfExists('shipyard_maps');
    }
};
