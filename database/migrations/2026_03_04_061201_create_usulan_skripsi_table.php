<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_skripsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->onDelete('cascade');
            $table->string('judul');
            $table->text('deskripsi');
            $table->foreignId('kbk_id')->constrained('kbk');
            $table->enum('jalur', ['reguler', 'publikasi'])->default('reguler');
            $table->string('file_proposal')->nullable();
            
            // Status workflow
            $table->enum('status', [
                'draft',
                'submitted',
                'under_review',
                'approved',
                'rejected',
                'cancelled',
            ])->default('draft');
            $table->boolean('is_active')->default(false);
            
            $table->text('catatan_koordinator')->nullable();
            $table->text('alasan_penolakan')->nullable();
            
            // Pembimbing (diisi oleh koordinator setelah approved)
            $table->foreignId('pembimbing_utama_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pembimbing_pendamping_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Penguji (diisi oleh koordinator setelah approved)
            $table->foreignId('penguji_1_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('penguji_2_id')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_skripsi');
    }
};
