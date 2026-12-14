<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voting', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('periode_id')->constrained('periode_voting')->restrictOnDelete();
            $table->unsignedBigInteger('kontestan_id');
            $table->enum('kategori', ['Kakang', 'Senduk']);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['periode_id', 'user_id', 'kategori'], 'uq_vote_periode_user_kategori');
            $table->foreign(['kontestan_id', 'periode_id', 'kategori'], 'fk_vote_kontestan_periode')
                ->references(['id', 'periode_id', 'kategori'])
                ->on('kontestan')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->index(['periode_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voting');
    }
};
