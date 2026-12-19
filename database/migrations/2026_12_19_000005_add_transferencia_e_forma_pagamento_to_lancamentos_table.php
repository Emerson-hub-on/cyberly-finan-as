<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            // Nulo em entradas e transferências.
            $table->enum('forma_pagamento', ['dinheiro', 'pix', 'debito', 'credito'])->nullable()->after('tipo');
            // Mesmo UUID na saída e na entrada que formam uma transferência entre contas.
            $table->uuid('transferencia_id')->nullable()->after('categoria_id')->index();
        });

        // Só preenche o que é certo; em conta corrente não há como saber se foi Pix ou débito.
        foreach (['carteira' => 'dinheiro', 'cartao' => 'credito'] as $tipoConta => $forma) {
            DB::table('lancamentos')
                ->where('tipo', 'saida')
                ->whereIn('conta_id', DB::table('contas')->where('tipo', $tipoConta)->select('id'))
                ->update(['forma_pagamento' => $forma]);
        }
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropIndex(['transferencia_id']);
            $table->dropColumn(['forma_pagamento', 'transferencia_id']);
        });
    }
};
