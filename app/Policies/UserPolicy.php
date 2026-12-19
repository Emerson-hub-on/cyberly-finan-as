<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * O admin gerencia os acessos das próprias finanças. O titular e o próprio admin ficam de fora
     * (cada um edita os seus dados no Perfil), o que garante que sempre reste um administrador.
     */
    public function update(User $user, User $acesso): bool
    {
        return $user->ehAdmin()
            && ! $acesso->ehTitular()
            && $acesso->idDasFinancas() === $user->idDasFinancas()
            && ! $acesso->is($user);
    }

    public function delete(User $user, User $acesso): bool
    {
        return $this->update($user, $acesso);
    }
}
