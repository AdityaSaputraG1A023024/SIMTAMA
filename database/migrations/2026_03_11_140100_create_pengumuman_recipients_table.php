<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengumuman_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->onDelete('cascade');
            
            // recipient_type: 'user' atau 'role'
            $table->enum('recipient_type', ['user', 'role']);
            
            // recipient_value: 
            // - Jika type 'user': berisi user_id
            // - Jika type 'role': berisi nama role (mahasiswa, dosen, koordinator, admin)
            $table->string('recipient_value');
            
            $table->timestamps();

            // Composite unique dengan nama yang lebih pendek
            $table->unique(['pengumuman_id', 'recipient_type', 'recipient_value'], 'unique_pengumuman_recipient');
            
            // Index untuk query sering digunakan
            $table->index('pengumuman_id');
            $table->index('recipient_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman_recipients');
    }
};
