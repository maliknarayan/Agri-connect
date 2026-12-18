<?php

namespace App\Http\Requests\Profile;

use App\Enums\FarmingType;
use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFarmerProfileRequest extends FormRequest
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
            'address' => ['nullable', 'string', 'max:500'],
            'farming_type' => ['required', Rule::enum(FarmingType::class)],
            'primary_crops' => ['required', 'array', 'min:1', 'max:10'],
            'primary_crops.*' => ['required', 'string', 'max:60', 'distinct'],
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
            'primary_crops' => 'primary crops',
            'farming_type' => 'farming type',
        ];
    }
}
