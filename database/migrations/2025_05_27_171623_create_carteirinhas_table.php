<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carteirinhas', function (Blueprint $table) {
            $table->id();

            $table->uuid('id_usuario_logado')->nullable();

            $table->char('cpf', 11)->unique();

            $table->date('validade')->default('2027-12-30');

            $table->boolean('excluido')->default(false);

            $table->unsignedBigInteger('uf_id')->nullable()->index();
            $table->unsignedBigInteger('municipio_id')->nullable()->index();
            $table->unsignedBigInteger('cargo_id')->nullable()->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carteirinhas');
    }
};
