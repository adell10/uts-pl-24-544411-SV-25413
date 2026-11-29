<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_plans', function (Blueprint $table) {
            $table->id();
            // Rencana selalu milik satu pengguna & satu kafe; ikut terhapus kalau induknya dihapus
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cafe_id')->unique()->constrained()->cascadeOnDelete(); // 1 kafe = maks 1 rencana
            $table->date('planned_on');
            $table->string('note', 100)->nullable();
            $table->timestamps();

            // 1 pengguna = maks 1 rencana per tanggal
            $table->unique(['user_id', 'planned_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_plans');
    }
};
