<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anexos', function (Blueprint $table) {
            $table->id();

            $table->uuid('id_usuario_logado')->nullable();

            $table->enum('tipo', ['foto', 'termo'])->default('foto');
            $table->unsignedBigInteger('id_carteirinha');
            $table->string('caminho');
            $table->string('nome')->nullable();
            $table->text('descricao')->nullable();
            $table->boolean('excluido')->default(false);

            $table->timestamps();

            $table->unique(['id_carteirinha', 'tipo'], 'unique_anexo_por_tipo');

            $table->foreign('id_carteirinha')->references('id')->on('carteirinhas')->onDelete('cascade');

            $table->index('id_usuario_logado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anexos');
    }
};
