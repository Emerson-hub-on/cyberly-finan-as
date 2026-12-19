<?php

namespace App\Http\Requests;

use App\Enums\TipoConta;
use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $conta = $this->route('conta');

        return $conta === null || $this->user()->can('update', $conta);
    }

    protected function prepareForValidation(): void
    {
        $ehCartao = $this->input('tipo') === TipoConta::Cartao->value;

        $this->merge([
            'saldo_inicial' => Dinheiro::normalizar($this->input('saldo_inicial')) ?? '0',
            'dia_fechamento' => $ehCartao ? $this->input('dia_fechamento') : null,
            'dia_vencimento' => $ehCartao ? $this->input('dia_vencimento') : null,
            'ativo' => $this->boolean('ativo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100'],
            'tipo' => ['required', Rule::enum(TipoConta::class)],
            'saldo_inicial' => ['required', 'decimal:0,2', 'between:-9999999999.99,9999999999.99'],
            'dia_fechamento' => ['nullable', 'required_if:tipo,cartao', 'integer', 'between:1,31'],
            'dia_vencimento' => ['nullable', 'required_if:tipo,cartao', 'integer', 'between:1,31'],
            'ativo' => ['boolean'],
        ];
    }
}
