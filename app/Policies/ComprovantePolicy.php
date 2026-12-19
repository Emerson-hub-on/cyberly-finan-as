<?php

namespace App\Policies;

use App\Models\Comprovante;
use App\Models\User;

class ComprovantePolicy
{
    /** O lançamento vem nulo quando foi excluído, e aí o comprovante também deixa de abrir. */
    public function view(User $user, Comprovante $comprovante): bool
    {
        return $comprovante->lancamento?->user_id === $user->idDasFinancas();
    }

    public function delete(User $user, Comprovante $comprovante): bool
    {
        return $this->view($user, $comprovante);
    }
}
