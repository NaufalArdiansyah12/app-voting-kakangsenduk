<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vote_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('periode_id')->constrained('periode_voting')->restrictOnDelete();
            $table->unsignedBigInteger('kontestan_id');
            $table->enum('kategori', ['Kakang', 'Senduk']);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('gross_amount');
            $table->string('status', 20)->default('pending');
            $table->string('supporter', 40)->nullable();
            $table->string('comment', 280)->nullable();
            $table->text('checkout_url')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign(['kontestan_id', 'periode_id', 'kategori'], 'fk_order_kontestan_periode')
                ->references(['id', 'periode_id', 'kategori'])->on('kontestan')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->index(['kontestan_id', 'status']);
            $table->index(['periode_id', 'status', 'paid_at']);
            $table->index(['user_id', 'periode_id', 'status', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_orders');
    }
};
