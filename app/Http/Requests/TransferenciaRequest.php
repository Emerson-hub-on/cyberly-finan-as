<?php

namespace App\Http\Requests;

use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferenciaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['valor' => Dinheiro::normalizar($this->input('valor'))]);
    }

    public function rules(): array
    {
        $titular = $this->user()->donoDasFinancas();
        $contasAtuais = $this->route('transferencia')
            ? $titular->lancamentos()->where('transferencia_id', $this->route('transferencia'))->pluck('conta_id')->all()
            : [];

        $contaValida = Rule::exists('contas', 'id')
            ->where('user_id', $titular->id)
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('ativo', true)->orWhereIn('id', $contasAtuais)));

        return [
            'conta_origem_id' => ['required', 'integer', $contaValida],
            'conta_destino_id' => ['required', 'integer', 'different:conta_origem_id', $contaValida],
            'valor' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'data' => ['required', 'date_format:Y-m-d'],
            'descricao' => ['nullable', 'string', 'max:255'],
            'observacao' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
