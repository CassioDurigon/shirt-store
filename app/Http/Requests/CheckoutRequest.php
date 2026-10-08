<?php

namespace App\Http\Requests;

use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['cpf', 'cep', 'phone'] as $key) {
            if (is_string($this->input($key))) {
                $normalized[$key] = preg_replace('/\D/', '', $this->input($key));
            }
        }
        if (is_string($this->input('email'))) {
            $normalized['email'] = mb_strtolower(trim($this->input('email')));
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        return ['recipient' => 'required|string|min:3|max:150', 'state' => ['required', Rule::in(config('shop.ufs'))], 'city' => 'required|string|max:100', 'street' => 'required|string|max:150', 'number' => 'required|string|max:30', 'complement' => 'nullable|string|max:150', 'phone' => ['required', 'regex:/^[1-9][0-9]9[0-9]{8}$/D'], 'cep' => 'required|digits:8', 'cpf' => ['required', new Cpf], 'email' => 'required|email:rfc|max:190', 'checkout_nonce' => ['required', 'string', Rule::in([session('checkout_nonce')])], 'terms' => 'accepted'];
    }

    public function messages(): array
    {
        return ['required' => 'Preencha o campo :attribute.', 'phone.regex' => 'Informe um celular com DDD e 9 dígitos.', 'terms.accepted' => 'Confirme a leitura dos termos.'];
    }
}
