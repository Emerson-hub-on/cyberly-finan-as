<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

class CategoriaPolicy
{
    public function update(User $user, Categoria $categoria): bool
    {
        return $categoria->user_id === $user->idDasFinancas();
    }

    public function delete(User $user, Categoria $categoria): bool
    {
        return $this->update($user, $categoria);
    }
}
