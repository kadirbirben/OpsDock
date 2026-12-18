<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('group')->default('general');
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'objectguid')) {
                $table->string('objectguid')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'dn')) {
                $table->string('dn')->nullable()->after('objectguid');
            }
            if (!Schema::hasColumn('users', 'is_ldap_user')) {
                $table->boolean('is_ldap_user')->default(false)->after('dn');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['objectguid', 'dn', 'is_ldap_user']);
        });
    }
};
