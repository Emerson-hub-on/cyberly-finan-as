<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Conta ou categoria com histórico não pode ser apagada; a conta deve ser desativada.
            $table->foreignId('conta_id')->constrained('contas')->restrictOnDelete();
            // Nulo para transferências e transações importadas ainda não categorizadas.
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $table->enum('tipo', ['entrada', 'saida']);
            // Sempre positivo: quem define o sinal é o tipo.
            $table->decimal('valor', 12, 2);
            $table->date('data');
            $table->string('descricao');
            $table->text('observacao')->nullable();
            // A tabela de recorrências chega na Fase 2; a chave estrangeira será criada junto com ela.
            $table->unsignedBigInteger('recorrencia_id')->nullable();
            $table->unsignedSmallInteger('parcela_atual')->nullable();
            $table->unsignedSmallInteger('total_parcelas')->nullable();
            $table->enum('origem', ['manual', 'importado', 'open_finance'])->default('manual');
            $table->string('id_externo', 191)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'data']);
            $table->index(['user_id', 'categoria_id', 'data']);
            $table->unique(['conta_id', 'id_externo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamentos');
    }
};
