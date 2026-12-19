<?php

namespace App\Http\Requests\Equipment;

use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentListingRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
            'brand' => $this->filled('brand') ? trim((string) $this->input('brand')) : null,
            'model' => $this->filled('model') ? trim((string) $this->input('model')) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'equipment_category_id' => [
                'required',
                'integer',
                Rule::exists('equipment_categories', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:80'],
            'price_per_day' => ['required', 'numeric', 'gt:0', 'max:99999.99'],
            'is_available' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], $this->locationRules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'equipment_category_id' => 'category',
            'price_per_day' => 'rental price per day',
            'is_available' => 'availability',
            'state_id' => 'state',
            'district_id' => 'district',
            'taluka_id' => 'taluka',
            'village_id' => 'village',
        ];
    }
}
