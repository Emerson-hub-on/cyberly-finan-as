<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nome', 100);
            $table->enum('tipo', ['carteira', 'corrente', 'cartao']);
            $table->decimal('saldo_inicial', 12, 2)->default(0);
            // Preenchidos apenas em contas do tipo cartão.
            $table->unsignedTinyInteger('dia_fechamento')->nullable();
            $table->unsignedTinyInteger('dia_vencimento')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas');
    }
};
