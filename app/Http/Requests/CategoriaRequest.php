<?php

namespace App\Http\Requests;

use App\Enums\RegraSugestao;
use App\Enums\TipoLancamento;
use App\Models\Categoria;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $categoria = $this->route('categoria');

        return $categoria === null || $this->user()->can('update', $categoria);
    }

    protected function prepareForValidation(): void
    {
        // As sugestões olham só para gastos, e subcategorias já somam na principal.
        if ($this->input('tipo') !== TipoLancamento::Saida->value || $this->filled('parent_id')) {
            $this->merge(['regra' => null]);
        }
    }

    public function rules(): array
    {
        $titularId = $this->user()->idDasFinancas();
        $tipo = is_string($this->input('tipo')) ? $this->input('tipo') : '';
        $paiId = is_scalar($this->input('parent_id')) ? $this->input('parent_id') : null;
        /** @var ?Categoria $categoria */
        $categoria = $this->route('categoria');

        return [
            'nome' => ['bail', 'required', 'string', 'max:100', Rule::unique('categorias')
                ->where('user_id', $titularId)
                ->where('tipo', $tipo)
                ->where('parent_id', $paiId)
                ->ignore($categoria)],
            'tipo' => ['required', Rule::enum(TipoLancamento::class), function (string $campo, mixed $valor, Closure $falhar) use ($categoria) {
                if ($categoria && $valor !== $categoria->tipo->value && $categoria->tipoTravado()) {
                    $falhar('O tipo não pode mudar porque a categoria já tem lançamentos ou subcategorias.');
                }
            }],
            'parent_id' => ['nullable', 'integer', Rule::exists('categorias', 'id')
                ->where('user_id', $titularId)
                ->where('tipo', $tipo)
                ->whereNull('parent_id'),
                function (string $campo, mixed $valor, Closure $falhar) use ($categoria) {
                    if ($categoria && ((int) $valor === $categoria->id || $categoria->subcategorias()->exists())) {
                        $falhar('Esta categoria não pode ficar dentro de outra.');
                    }
                }],
            'cor' => ['required', Rule::in(array_keys(Categoria::CORES))],
            'icone' => ['required', Rule::in(array_keys(Categoria::ICONES))],
            'regra' => ['nullable', Rule::enum(RegraSugestao::class)],
        ];
    }
}
