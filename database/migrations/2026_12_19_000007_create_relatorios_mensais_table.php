<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relatorios_mensais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('mes_referencia', 7)->comment('YYYY-MM');
            $table->decimal('total_entradas', 14, 2);
            $table->decimal('total_saidas', 14, 2);
            $table->decimal('saldo', 14, 2);
            $table->json('resumo_json');
            $table->text('sugestoes_texto')->nullable();
            $table->timestamp('gerado_em');
            $table->timestamps();

            $table->unique(['user_id', 'mes_referencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relatorios_mensais');
    }
};
