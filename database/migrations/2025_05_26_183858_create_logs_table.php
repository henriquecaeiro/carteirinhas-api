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
        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('id_usuario');
            $table->uuid('id_usuario_logado');
            $table->timestamps();
            $table->index('id_usuario', 'idx_relatorio_usuario');
            $table->index('id_usuario_logado', 'idx_relatorio_usuario_logado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logs');
    }
};
