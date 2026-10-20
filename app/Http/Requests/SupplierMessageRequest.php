<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Rules\Cpf;
use App\Rules\YupooUrl;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;

class SupplierMessageRequest extends OrderSelectionRequest
{
    public const RECIPIENT_FIELDS = [
        'name' => 'Nome do destinatário', 'state' => 'Estado/Província', 'city' => 'Cidade',
        'address' => 'endereço', 'phone' => 'Telefone', 'postal_code' => 'código postal',
        'cpf' => 'CPF', 'email' => 'email',
    ];

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $validator->errors()->hasAny(['orders', 'orders.*'])) {
            parent::failedValidation($validator);
        }
        // Redisplay personal data only in this response, without flashing it to the session.
        $recipient = [];
        foreach (self::RECIPIENT_FIELDS as $field => $label) {
            $value = $this->input('recipient.'.$field);
            $recipient[$field] = is_string($value) ? $value : '';
        }
        throw new HttpResponseException(response()->view('admin.supplier-message', [
            'orders' => Order::with('items.product.supplier')->whereIn('id', $this->input('orders'))->orderBy('id')->get(),
            'fields' => self::RECIPIENT_FIELDS, 'recipient' => $recipient,
            'links' => is_array($this->input('links')) ? $this->input('links') : [],
            'saveRecipient' => $this->boolean('save_recipient') ? '1' : '0',
            'errors' => (new ViewErrorBag)->put('default', $validator->errors()),
        ], 422, ['Cache-Control' => 'no-store, private']));
    }

    protected function prepareForValidation(): void
    {
        $recipient = $this->input('recipient');
        if (is_array($recipient)) {
            foreach (['phone', 'postal_code', 'cpf'] as $field) {
                if (is_string($recipient[$field] ?? null)) {
                    $recipient[$field] = preg_replace('/\D/', '', $recipient[$field]);
                }
            }
            $this->merge(['recipient' => $recipient]);
        }
    }

    public function rules(): array
    {
        return parent::rules() + [
            'links' => 'required|array|max:5000',
            'links.*' => ['required', 'string', 'max:2048', 'url:https', new YupooUrl],
            'recipient' => 'required|array',
            'recipient.name' => 'required|string|min:3|max:150',
            'recipient.state' => 'required|string|max:100',
            'recipient.city' => 'required|string|max:150',
            'recipient.address' => 'required|string|max:500',
            'recipient.phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/D'],
            'recipient.postal_code' => ['required', 'string', 'regex:/^[0-9]{8}$/D'],
            'recipient.cpf' => ['required', 'string', new Cpf],
            'recipient.email' => 'required|email|max:255',
            'save_recipient' => 'sometimes|boolean',
        ];
    }

    public function attributes(): array
    {
        return ['recipient.name' => 'nome do destinatário', 'recipient.state' => 'estado/província', 'recipient.city' => 'cidade', 'recipient.address' => 'endereço', 'recipient.phone' => 'telefone', 'recipient.postal_code' => 'código postal', 'recipient.cpf' => 'CPF', 'recipient.email' => 'e-mail', 'links.*' => 'link do Yupoo'];
    }
}
