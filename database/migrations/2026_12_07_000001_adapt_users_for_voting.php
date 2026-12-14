<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists()) {
            throw new LogicException('Existing users need verified phone numbers before applying the voting schema.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nama');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nama', 100)->change();
            $table->string('email', 100)->change();
            $table->string('no_hp', 20);
            $table->enum('role', ['admin', 'pemilih'])->default('pemilih');
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status']);
            $table->dropColumn(['no_hp', 'role', 'status']);
            $table->string('nama')->change();
            $table->string('email')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nama', 'name');
        });
    }
};
