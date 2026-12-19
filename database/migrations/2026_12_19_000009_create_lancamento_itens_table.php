<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Produtos da nota fiscal. São informativos: quem vale para os totais é o valor do lançamento.
        Schema::create('lancamento_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_id')->constrained('lancamentos')->cascadeOnDelete();
            $table->string('descricao');
            $table->decimal('quantidade', 12, 4)->nullable();
            $table->string('unidade', 10)->nullable();
            $table->decimal('valor', 12, 2)->comment('Total do item');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento_itens');
    }
};
