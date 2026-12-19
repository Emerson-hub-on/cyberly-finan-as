<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AcessoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $acesso = $this->route('acesso');

        return $acesso === null
            ? $this->user()->can('administrar')
            : $this->user()->can('update', $acesso);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['ativo' => $this->boolean('ativo')]);
    }

    public function rules(): array
    {
        $acesso = $this->route('acesso');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($acesso)],
            'password' => [$acesso ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'ativo' => ['boolean'],
        ];
    }
}
