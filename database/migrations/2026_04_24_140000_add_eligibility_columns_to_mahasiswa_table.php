<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->boolean('is_eligible_ta')->default(false)->after('jalur_selected_at');
            $table->timestamp('eligible_checked_at')->nullable()->after('is_eligible_ta');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropColumn(['is_eligible_ta', 'eligible_checked_at']);
        });
    }
};
