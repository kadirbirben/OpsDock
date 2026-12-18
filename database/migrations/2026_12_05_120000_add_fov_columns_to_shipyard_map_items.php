<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipyard_map_items', function (Blueprint $table) {
            $table->decimal('fov_angle', 6, 2)->default(0)->after('y_percent');
            $table->decimal('fov_spread', 5, 2)->default(65)->after('fov_angle');
            $table->decimal('fov_range', 5, 2)->default(9)->after('fov_spread');
            $table->string('fov_color', 20)->nullable()->after('fov_range');
        });
    }

    public function down(): void
    {
        Schema::table('shipyard_map_items', function (Blueprint $table) {
            $table->dropColumn(['fov_angle', 'fov_spread', 'fov_range', 'fov_color']);
        });
    }
};
