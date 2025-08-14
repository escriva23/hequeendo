<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'price_type' => ['required', 'string', Rule::in(['fixed', 'per_hour'])],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please provide a service name.',
            'description.required' => 'Please provide a service description.',
            'price.required' => 'Please provide a service price.',
            'price.numeric' => 'Price must be a valid number.',
            'price.min' => 'Price cannot be negative.',
            'price.max' => 'Price cannot exceed 999,999.99.',
            'price_type.required' => 'Please specify the price type.',
            'price_type.in' => 'Price type must be either "fixed" or "per_hour".',
            'service_category_id.required' => 'Please select a service category.',
            'service_category_id.exists' => 'The selected service category does not exist.',
            'status.in' => 'Status must be either "active" or "inactive".',
        ];
    }
}


