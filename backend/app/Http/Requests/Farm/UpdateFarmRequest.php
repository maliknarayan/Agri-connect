<?php

namespace App\Http\Requests\Farm;

use App\Enums\IrrigationType;
use App\Enums\LandUnit;
use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFarmRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'farm_name' => ['required', 'string', 'max:120'],
            'total_land_area' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'land_unit' => ['required', Rule::enum(LandUnit::class)],
            'irrigation_type' => ['nullable', Rule::enum(IrrigationType::class)],
            'address' => ['nullable', 'string', 'max:500'],
            'is_primary' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image_ids' => ['nullable', 'array', 'max:20'],
            'remove_image_ids.*' => ['integer'],
        ], $this->locationRules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'state_id' => 'state',
            'district_id' => 'district',
            'taluka_id' => 'taluka',
            'village_id' => 'village',
            'total_land_area' => 'total land area',
            'land_unit' => 'land unit',
            'irrigation_type' => 'irrigation type',
            'remove_image_ids' => 'images to remove',
        ];
    }
}
