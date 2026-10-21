<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->active;
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:200', 'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:200', Rule::unique('products', 'slug')->ignore($this->route('product'))], 'description' => 'nullable|string|max:10000', 'season' => 'nullable|string|max:30', 'category_id' => 'nullable|integer|exists:categories,id', 'club_id' => 'nullable|integer|exists:clubs,id', 'product_type_id' => 'required|integer|exists:product_types,id', 'price' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/D'], 'previous_price' => ['nullable', 'numeric', 'gt:0', 'regex:/^\d{1,6}(\.\d{1,2})?$/D'], 'sizes' => 'required|array|min:1', 'sizes.*' => ['integer', 'distinct', Rule::exists('sizes', 'id')->where('active', true)], 'published' => 'boolean', 'active' => 'boolean', 'featured' => 'boolean', 'stock_quantity' => 'sometimes|required|integer|min:0|max:1000000', 'image_urls' => 'nullable|string|max:20000'];
    }
}
