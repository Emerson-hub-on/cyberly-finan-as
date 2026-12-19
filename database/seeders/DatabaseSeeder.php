<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Cria contas e categorias padrão para os usuários já cadastrados. */
    public function run(): void
    {
        $this->call([
            ContaSeeder::class,
            CategoriaSeeder::class,
        ]);
    }
}
