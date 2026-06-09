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
        Schema::create('cadastro_externo_recusa', function (Blueprint $table) {
            $table->id();

            $table->uuid('id_usuario_logado');

            $table->unsignedBigInteger('id_cadastro');

            $table->boolean('nome')->default(false);

            $table->boolean('cpf')->default(false);

            $table->boolean('email')->default(false);

            $table->boolean('telefone')->default(false);

            $table->boolean('cargo')->default(false);

            $table->boolean('uf_id')->default(false);

            $table->boolean('municipio_id')->default(false);

            $table->boolean('foto')->default(false);

            $table->boolean('anexo')->default(false);

            $table->boolean('excluido')->default(false);

            $table->boolean('nascimento')->default(false);

            $table->text('observacao')->nullable();

            $table->timestamps();

            $table->foreign('id_cadastro')
                ->references('id')->on('cadastro_externo')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cadastro_externo_recusa');
    }
};
