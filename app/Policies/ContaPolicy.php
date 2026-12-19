<?php

namespace App\Policies;

use App\Models\Conta;
use App\Models\User;

class ContaPolicy
{
    public function update(User $user, Conta $conta): bool
    {
        return $conta->user_id === $user->idDasFinancas();
    }

    public function delete(User $user, Conta $conta): bool
    {
        return $this->update($user, $conta);
    }
}
