<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // Como a categoria conta nas sugestões do relatório, seja qual for o nome dela.
            $table->enum('regra', ['lazer', 'assinaturas', 'dividas'])->nullable()->after('icone');
        });

        foreach (['Lazer' => 'lazer', 'Assinaturas' => 'assinaturas', 'Empréstimos e dívidas' => 'dividas'] as $nome => $regra) {
            DB::table('categorias')
                ->where('nome', $nome)->where('tipo', 'saida')->whereNull('parent_id')
                ->update(['regra' => $regra]);
        }
    }

    public function down(): void
    {
        Schema::table('categorias', fn (Blueprint $table) => $table->dropColumn('regra'));
    }
};
