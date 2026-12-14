<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontestan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_voting')->restrictOnDelete();
            $table->string('nomor_peserta', 10);
            $table->string('nama', 100);
            $table->enum('kategori', ['Kakang', 'Senduk']);
            $table->string('asal_instansi', 150);
            $table->string('foto')->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->text('prestasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->unique(['periode_id', 'nomor_peserta', 'kategori'], 'uq_nomor_periode');
            $table->unique(['id', 'periode_id', 'kategori'], 'uq_kontestan_periode');
            $table->index(['periode_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontestan');
    }
};
