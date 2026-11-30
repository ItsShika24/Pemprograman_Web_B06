<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel fitur diferensiasi: Pengumuman Mata Kuliah (#7 Spec §2.2).
     * Terpisah dari skema inti Bagian 4 dan 100% reversible.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('content');
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();

            $table->index(['course_id', 'is_pinned', 'created_at']);
        });
    }

    /**
     * Menghapus tabel announcements saat rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
