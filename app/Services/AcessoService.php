<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class AcessoService
{
    /**
     * O titular e todos os acessos às finanças dele.
     *
     * @return Collection<int, User>
     */
    public function listar(User $titular): Collection
    {
        return User::whereKey($titular->id)
            ->orWhere('titular_id', $titular->id)
            ->orderByRaw('titular_id IS NOT NULL')
            ->orderBy('name')
            ->get();
    }

    public function criar(User $titular, array $dados): User
    {
        $acesso = new User;
        $acesso->forceFill([...$dados, 'titular_id' => $titular->id])->save();

        return $acesso;
    }

    public function atualizar(User $acesso, array $dados): void
    {
        if (blank($dados['password'] ?? null)) {
            unset($dados['password']);
        } else {
            // Invalida o "lembrar de mim" de quem conhecia a senha antiga.
            $dados['remember_token'] = Str::random(60);
        }

        $acesso->forceFill($dados)->save();
    }
}
