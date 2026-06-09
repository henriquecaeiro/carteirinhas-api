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
        Schema::create('cadastro_externo', function (Blueprint $table) {
            $table->id();

            $table->string('nome');

            $table->char('cpf', 11)->unique();

            $table->date('nascimento');

            $table->char('telefone', 11);

            $table->string('email');

            $table->string('genero');

            $table->integer('cargo');

            $table->unsignedBigInteger('partido_id')->nullable()->index();

            $table->string('status')->default('Solicitação Externa');

            $table->unsignedBigInteger('uf_id')->nullable()->index();

            $table->unsignedBigInteger('municipio_id')->nullable()->index();

            $table->string('foto');

            $table->string('anexo')->nullable();

            $table->string('observacao')->nullable();

            $table->boolean('excluido')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cadastro_externo');
    }
};
