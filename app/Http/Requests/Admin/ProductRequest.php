<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match ($this->route()?->getActionMethod()) {
            'store' => $this->storeRules(),
            'update' => $this->updateRules(),
            default => [],
        };
    }

    // Validation rules for creating a product
    private function storeRules(): array
    {
        return [
            'category_id' => [
                'required',
                'uuid',
                'exists:categories,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'slug' => [
                'nullable',
                'string',
                'max:255',
            ],
            'sku' => [
                'nullable',
                'string',
                'max:255',
                'unique:products,sku',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'price' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'status' => [
                'sometimes',
                'in:draft,published',
            ],
            'is_featured' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    // Validation rules for updating a product
    private function updateRules(): array
    {
        $product = $this->route('product');

        return [
            'category_id' => [
                'sometimes',
                'required',
                'uuid',
                'exists:categories,id',
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'slug')
                    ->ignore($product?->id),
            ],
            'sku' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'sku')
                    ->ignore($product?->id),
            ],
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'price' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
            ],
            'status' => [
                'sometimes',
                'in:draft,published',
            ],
            'is_featured' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    // Return validation errors as JSON
    protected function failedValidation(
        \Illuminate\Contracts\Validation\Validator $validator
    ): void {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
