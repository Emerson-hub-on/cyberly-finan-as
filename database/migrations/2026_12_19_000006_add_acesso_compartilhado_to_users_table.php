<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nulo = titular (dono das finanças). Preenchido = acesso às finanças desse titular.
            $table->foreignId('titular_id')->nullable()->after('id')->constrained('users')->restrictOnDelete();
            $table->boolean('admin')->default(false)->after('password');
            $table->boolean('ativo')->default(true)->after('admin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('titular_id');
            $table->dropColumn(['admin', 'ativo']);
        });
    }
};
