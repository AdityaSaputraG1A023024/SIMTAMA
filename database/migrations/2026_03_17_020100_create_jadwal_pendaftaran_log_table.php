<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pendaftaran_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pendaftaran_id')->constrained('jadwal_pendaftaran')->onDelete('cascade');
            $table->foreignId('changed_by')->constrained('users')->onDelete('cascade');
            $table->date('old_tanggal')->nullable();
            $table->time('old_jam_mulai')->nullable();
            $table->time('old_jam_selesai')->nullable();
            $table->string('old_ruang', 100)->nullable();
            $table->date('new_tanggal')->nullable();
            $table->time('new_jam_mulai')->nullable();
            $table->time('new_jam_selesai')->nullable();
            $table->string('new_ruang', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pendaftaran_log');
    }
};
