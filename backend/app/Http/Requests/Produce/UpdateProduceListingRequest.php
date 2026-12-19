<?php

namespace App\Http\Requests\Produce;

use App\Enums\ProduceUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProduceListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $profileId = $this->user()?->farmerProfile?->id;

        return [
            'farm_id' => [
                'required',
                'integer',
                Rule::exists('farms', 'id')->where('farmer_profile_id', $profileId),
            ],
            'product_category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'unit' => ['required', Rule::enum(ProduceUnit::class)],
            'price_per_unit' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'available_quantity' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image_ids' => ['nullable', 'array', 'max:20'],
            'remove_image_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'farm_id' => 'farm',
            'product_category_id' => 'category',
            'price_per_unit' => 'price per unit',
            'available_quantity' => 'available quantity',
            'remove_image_ids' => 'images to remove',
        ];
    }
}
