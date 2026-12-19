<?php

namespace App\Policies;

use App\Models\Lancamento;
use App\Models\User;

class LancamentoPolicy
{
    public function update(User $user, Lancamento $lancamento): bool
    {
        return $lancamento->user_id === $user->idDasFinancas();
    }

    public function delete(User $user, Lancamento $lancamento): bool
    {
        return $this->update($user, $lancamento);
    }
}
