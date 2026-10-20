<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderSelectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->active;
    }

    public function rules(): array
    {
        return ['orders' => 'required|array|min:1|max:100', 'orders.*' => 'required|integer|distinct|exists:orders,id'];
    }

    public function messages(): array
    {
        return ['orders.required' => 'Selecione pelo menos um pedido.', 'orders.max' => 'Selecione no máximo 100 pedidos por vez.'];
    }
}
