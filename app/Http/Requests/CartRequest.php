<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['product_id' => 'required|integer|exists:products,id', 'variant_id' => 'required|integer|exists:product_variants,id', 'quantity' => 'required|integer|min:1|max:99', 'custom_name' => 'nullable|string|max:30', 'custom_number' => ['nullable', 'regex:/^\d{1,3}$/D']];
    }
}
