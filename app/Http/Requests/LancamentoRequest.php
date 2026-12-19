<?php

namespace App\Http\Requests;

use App\Enums\FormaPagamento;
use App\Enums\TipoConta;
use App\Enums\TipoLancamento;
use App\Models\Conta;
use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lancamento = $this->route('lancamento');

        return $lancamento === null || $this->user()->can('update', $lancamento);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['valor' => Dinheiro::normalizar($this->input('valor'))]);
    }

    public function rules(): array
    {
        $titularId = $this->user()->idDasFinancas();
        $contaAtualId = $this->route('lancamento')?->conta_id;

        return [
            'nfce' => ['nullable', 'string', Rule::in([$this->session()->get('nfce.chave', '')])],
            'tipo' => ['required', Rule::enum(TipoLancamento::class), ...($this->filled('nfce') ? ['in:saida'] : [])],
            'valor' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'data' => ['required', 'date_format:Y-m-d'],
            'descricao' => ['required', 'string', 'max:255'],
            'observacao' => ['nullable', 'string', 'max:2000'],
            'conta_id' => ['required', 'integer', Rule::exists('contas', 'id')
                ->where('user_id', $titularId)
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $contaAtualId)))],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')
                ->where('user_id', $titularId)
                ->where('tipo', is_string($this->input('tipo')) ? $this->input('tipo') : '')],
            'forma_pagamento' => ['exclude_if:tipo,entrada', 'required', Rule::enum(FormaPagamento::class)],
            'comprovantes' => ['exclude_if:tipo,entrada', 'nullable', 'array', 'max:10'],
            'comprovantes.*' => ['exclude_if:tipo,entrada', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return ['nfce.in' => 'A leitura desta nota expirou. Leia o QR Code de novo.'];
    }

    /** Cartão de crédito e conta do tipo cartão sempre andam juntos. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('tipo') !== TipoLancamento::Saida->value) {
                return;
            }

            $contaEhCartao = Conta::find($this->input('conta_id'))->tipo === TipoConta::Cartao;
            $formaEhCredito = $this->input('forma_pagamento') === FormaPagamento::Credito->value;

            if ($contaEhCartao && ! $formaEhCredito) {
                $validator->errors()->add('forma_pagamento', 'Nesta conta, a forma de pagamento deve ser cartão de crédito.');
            } elseif ($formaEhCredito && ! $contaEhCartao) {
                $validator->errors()->add('conta_id', 'Para pagar com cartão de crédito, escolha uma conta do tipo cartão.');
            }
        }];
    }

    public function dados(): array
    {
        return $this->safe()->except(['comprovantes', 'nfce']);
    }

    /** A nota lida fica na sessão: os itens e a chave não vêm do formulário. */
    public function nota(): ?array
    {
        return $this->filled('nfce') ? $this->session()->get('nfce') : null;
    }

    public function arquivos(): array
    {
        return $this->validated('comprovantes') ?? [];
    }
}
