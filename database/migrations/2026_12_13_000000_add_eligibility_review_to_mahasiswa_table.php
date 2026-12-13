<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->json('eligibility_answers')->nullable()->after('eligible_checked_at');
            $table->timestamp('eligibility_verified_at')->nullable()->after('eligibility_answers');
            $table->foreignId('eligibility_verified_by')->nullable()->after('eligibility_verified_at')->constrained('users')->nullOnDelete();
        });

        // Students who have not selected a path must complete the new review
        // workflow; prior self-declarations alone do not count as verification.
        DB::table('mahasiswa')
            ->whereNull('jalur')
            ->update([
                'is_eligible_ta' => false,
                'eligible_checked_at' => null,
            ]);
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('eligibility_verified_by');
            $table->dropColumn(['eligibility_answers', 'eligibility_verified_at']);
        });
    }
};
