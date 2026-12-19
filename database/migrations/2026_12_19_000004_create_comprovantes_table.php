<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprovantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_id')->constrained('lancamentos')->cascadeOnDelete();
            // Relativo ao disco privado: comprovantes/{ano}/{mes}/arquivo.
            $table->string('caminho');
            $table->string('nome_original');
            $table->string('mime', 100);
            $table->unsignedInteger('tamanho')->comment('Em bytes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprovantes');
    }
};
