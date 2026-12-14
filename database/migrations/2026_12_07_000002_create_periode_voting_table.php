<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_voting', function (Blueprint $table) {
            $table->id();
            $table->string('nama_periode', 100);
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Nonaktif');
            $table->unsignedTinyInteger('slot_aktif')->nullable()
                ->virtualAs("CASE WHEN status = 'Aktif' THEN 1 ELSE NULL END");
            $table->timestamps();

            $table->unique('slot_aktif');
            $table->index(['status', 'tanggal_mulai', 'tanggal_selesai']);
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE periode_voting ADD CONSTRAINT chk_periode_dates CHECK (tanggal_selesai > tanggal_mulai)',
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_voting');
    }
};
