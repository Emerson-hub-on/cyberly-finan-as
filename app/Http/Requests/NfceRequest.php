<?php

namespace App\Http\Requests;

use App\Support\QrCodeNfce;
use DomainException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class NfceRequest extends FormRequest
{
    private QrCodeNfce $qr;

    public function rules(): array
    {
        return ['codigo' => ['required', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return ['codigo.required' => 'Leia o QR Code ou digite a chave da nota.'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                $this->qr = QrCodeNfce::ler($this->input('codigo'));
            } catch (DomainException $erro) {
                $validator->errors()->add('codigo', $erro->getMessage());
            }
        }];
    }

    public function qr(): QrCodeNfce
    {
        return $this->qr;
    }
}
