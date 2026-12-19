<?php

namespace App\Http\Requests\Auth;

use App\Enums\BuyerType;
use App\Enums\FarmingType;
use App\Enums\IrrigationType;
use App\Enums\LandUnit;
use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $mobile = preg_replace('/\D+/', '', (string) $this->input('mobile_number'));

        if (is_string($mobile) && strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }

        $contact = preg_replace('/\D+/', '', (string) $this->input('contact_number'));

        if (is_string($contact) && strlen($contact) === 12 && str_starts_with($contact, '91')) {
            $contact = substr($contact, 2);
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'mobile_number' => $mobile,
            'business_name' => trim((string) $this->input('business_name')),
            'business_description' => $this->filled('business_description')
                ? trim((string) $this->input('business_description'))
                : null,
            'contact_number' => $contact,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'role' => ['required', Rule::in(['farmer', 'buyer', 'equipment_owner'])],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'mobile_number' => [
                'required',
                'string',
                'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'mobile_number'),
            ],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terms' => ['required', 'accepted'],
            'address' => ['nullable', 'string', 'max:500'],

            // Farmer registration + first farm.
            'farming_type' => ['required_if:role,farmer', 'nullable', Rule::enum(FarmingType::class)],
            'primary_crops' => ['required_if:role,farmer', 'nullable', 'array', 'min:1', 'max:10'],
            'primary_crops.*' => ['required', 'string', 'max:60', 'distinct'],
            'farm_name' => ['required_if:role,farmer', 'nullable', 'string', 'max:120'],
            'total_land_area' => ['required_if:role,farmer', 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'land_unit' => ['required_if:role,farmer', 'nullable', Rule::enum(LandUnit::class)],
            'irrigation_type' => ['nullable', Rule::enum(IrrigationType::class)],
            'farm_address' => ['nullable', 'string', 'max:500'],

            // Buyer registration.
            'buyer_type' => ['required_if:role,buyer', 'nullable', Rule::enum(BuyerType::class)],

            // Equipment owner registration.
            'business_name' => ['required_if:role,equipment_owner', 'nullable', 'string', 'min:2', 'max:120'],
            'business_description' => ['nullable', 'string', 'max:2000'],
            'contact_number' => [
                'required_if:role,equipment_owner',
                'nullable',
                'string',
                'regex:/^[6-9][0-9]{9}$/',
            ],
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
            'farm_name' => 'farm name',
            'total_land_area' => 'total land area',
            'primary_crops' => 'primary crops',
            'farming_type' => 'farming type',
            'buyer_type' => 'buyer type',
            'business_name' => 'business name',
            'business_description' => 'business description',
            'contact_number' => 'contact number',
        ];
    }
}
