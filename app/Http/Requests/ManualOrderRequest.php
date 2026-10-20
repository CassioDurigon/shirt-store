<?php

namespace App\Http\Requests;

use App\Rules\YupooUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->active;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/\D/', '', $this->input('phone'))]);
        }
        $items = $this->input('items');
        if (is_array($items)) {
            foreach ($items as &$item) {
                if (is_array($item) && is_string($item['unit_price'] ?? null)) {
                    $item['unit_price'] = str_replace(',', '.', $item['unit_price']);
                }
            }
            unset($item);
            $this->merge(['items' => $items]);
        }
    }

    public function rules(): array
    {
        return [
            'submission_key' => 'required|uuid',
            'recipient' => 'required|string|min:3|max:150',
            'phone' => ['required', 'string', 'regex:/^[1-9][0-9][0-9]{8,9}$/D'],
            'email' => 'nullable|email|max:255',
            'status' => ['required', 'integer', Rule::exists('order_statuses', 'id')->where('active', true)],
            'note' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1|max:50',
            'items.*' => 'required|array',
            'items.*.name' => 'required|string|max:255',
            'items.*.supplier_url' => ['required', 'string', 'max:2048', 'url:https', new YupooUrl],
            'items.*.size' => 'required|string|max:50',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'items.*.unit_price' => ['required', 'string', 'regex:/^\d{1,5}(?:\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'items.*.custom_name' => 'nullable|string|max:30',
            'items.*.custom_number' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/D'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Informe um telefone válido com DDD.',
            'items.required' => 'Adicione pelo menos um item ao pedido.',
            'items.*.unit_price.regex' => 'Informe um valor unitário de até 99999,99, sem separador de milhares.',
            'items.*.custom_number.regex' => 'O número da personalização deve ter até 3 dígitos.',
        ];
    }

    public function attributes(): array
    {
        return ['recipient' => 'nome do cliente', 'phone' => 'telefone', 'status' => 'etapa', 'note' => 'observação', 'items.*.name' => 'descrição do item', 'items.*.size' => 'tamanho', 'items.*.quantity' => 'quantidade', 'items.*.unit_price' => 'valor unitário', 'items.*.custom_name' => 'nome da personalização'];
    }
}
