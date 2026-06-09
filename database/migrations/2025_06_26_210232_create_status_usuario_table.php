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
        Schema::create('status_usuario', function (Blueprint $table) {
            $table->id();

            // ID do usuário logado (interno)
            $table->uuid('id_usuario_logado')->nullable();

            $table->unsignedBigInteger('id_carteirinha');

            // ID do novo status
            $table->unsignedInteger('id_status');

            $table->timestamps();

            // FK do status
            $table->foreign('id_carteirinha')
                ->references('id')->on('carteirinhas')
                ->onDelete('restrict');

            // FK do status
            $table->foreign('id_status')
                ->references('id')->on('status')
                ->onDelete('restrict');

            // Índices para facilitar buscas
            $table->index('id_carteirinha');
            $table->index('id_usuario_logado');
            $table->index('id_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_usuario');
    }
};
