<?php

namespace App\Http\Requests;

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
        foreach (['phone'] as $key) {
            if (is_string($this->input($key))) {
                $normalized[$key] = preg_replace('/\D/', '', $this->input($key));
            }
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        return ['recipient' => 'required|string|min:3|max:150', 'phone' => ['required', 'string', 'regex:/^[1-9][0-9]9[0-9]{8}$/D'], 'checkout_nonce' => ['required', 'string', Rule::in([session('checkout_nonce')])], 'terms' => 'accepted'];
    }

    public function messages(): array
    {
        return ['required' => 'Preencha o campo :attribute.', 'phone.regex' => 'Informe um celular com DDD e 9 dígitos.', 'terms.accepted' => 'Confirme a leitura dos termos.'];
    }
}
