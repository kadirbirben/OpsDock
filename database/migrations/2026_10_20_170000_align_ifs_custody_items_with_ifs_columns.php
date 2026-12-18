<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ifs_custody_items', function (Blueprint $table) {
            if (!Schema::hasColumn('ifs_custody_items', 'zimmet_no')) {
                $table->string('zimmet_no', 60)->nullable()->index()->after('ifs_external_id');
            }
            if (!Schema::hasColumn('ifs_custody_items', 'aciklama')) {
                $table->string('aciklama', 500)->nullable()->after('zimmet_no');
            }
            if (!Schema::hasColumn('ifs_custody_items', 'taseron')) {
                $table->string('taseron', 100)->nullable()->after('aciklama');
            }
            if (!Schema::hasColumn('ifs_custody_items', 'taseron_adi')) {
                $table->string('taseron_adi', 190)->nullable()->after('taseron');
            }
            if (!Schema::hasColumn('ifs_custody_items', 'teslim_eden')) {
                $table->string('teslim_eden', 80)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'teslim_eden_adi')) {
                $table->string('teslim_eden_adi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'teslim_alan')) {
                $table->string('teslim_alan', 80)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'teslim_alan_adi')) {
                $table->string('teslim_alan_adi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'onaylayan')) {
                $table->string('onaylayan', 80)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'onaylayan_adi')) {
                $table->string('onaylayan_adi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'iade_eden')) {
                $table->string('iade_eden', 80)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'iade_eden_kisi')) {
                $table->string('iade_eden_kisi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'iade_alan')) {
                $table->string('iade_alan', 80)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'iade_alan_kisi')) {
                $table->string('iade_alan_kisi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'proje_no')) {
                $table->string('proje_no', 100)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'proje_adi')) {
                $table->string('proje_adi', 190)->nullable();
            }
            if (!Schema::hasColumn('ifs_custody_items', 'statu_text')) {
                $table->string('statu_text', 100)->nullable()->default('Zimmet Verildi');
            }
        });
    }

    public function down(): void
    {
        //
    }
};
