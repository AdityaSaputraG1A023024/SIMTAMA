<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kbk', function (Blueprint $table) {
            if (Schema::hasColumn('kbk', 'is_active')) {
                $table->dropColumn('is_active');
            }

            if (Schema::hasColumn('kbk', 'urutan')) {
                $table->dropColumn('urutan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kbk', function (Blueprint $table) {
            if (!Schema::hasColumn('kbk', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('deskripsi');
            }

            if (!Schema::hasColumn('kbk', 'urutan')) {
                $table->integer('urutan')->default(0)->after('is_active');
            }
        });
    }
};
