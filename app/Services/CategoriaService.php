<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoriaService
{
    /**
     * Categorias principais com as subcategorias e a quantidade de lançamentos de cada uma.
     *
     * @return Collection<int, Categoria>
     */
    public function listar(User $titular): Collection
    {
        return $titular->categorias()
            ->whereNull('parent_id')
            ->withCount('lancamentos')
            ->with(['subcategorias' => fn ($q) => $q->withCount('lancamentos')->orderBy('nome')])
            ->orderBy('nome')
            ->get();
    }

    /**
     * Para campos de seleção: cada principal seguida das suas subcategorias ("Moradia › Luz").
     *
     * @return Collection<int, Categoria>
     */
    public function opcoes(User $titular): Collection
    {
        return $titular->categorias()->with('categoriaPai')->get()
            ->sortBy(fn (Categoria $categoria) => Str::lower(Str::ascii(
                $categoria->parent_id ? $categoria->categoriaPai->nome."\t".$categoria->nome : $categoria->nome
            )))
            ->values();
    }

    /** Exclui a categoria ou devolve o motivo de não poder. */
    public function excluir(Categoria $categoria): ?string
    {
        if ($categoria->subcategorias()->exists()) {
            return 'Esta categoria tem subcategorias. Exclua ou mova as subcategorias antes.';
        }

        if ($categoria->lancamentos()->exists()) {
            return 'Esta categoria tem lançamentos e não pode ser excluída. Você pode renomeá-la ou trocar a categoria dos lançamentos.';
        }

        DB::transaction(function () use ($categoria) {
            // Lançamentos já excluídos não aparecem em tela nenhuma, mas ainda prenderiam a categoria.
            $categoria->lancamentos()->onlyTrashed()->update(['categoria_id' => null]);
            $categoria->delete();
        });

        return null;
    }
}
