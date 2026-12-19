<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipmentOwnerProfileRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $contact = preg_replace('/\D+/', '', (string) $this->input('contact_number'));

        if (is_string($contact) && strlen($contact) === 12 && str_starts_with($contact, '91')) {
            $contact = substr($contact, 2);
        }

        $this->merge([
            'business_name' => trim((string) $this->input('business_name')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'contact_number' => $contact,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'contact_number' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
        ], $this->locationRules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'business_name' => 'business name',
            'contact_number' => 'contact number',
            'state_id' => 'state',
            'district_id' => 'district',
            'taluka_id' => 'taluka',
            'village_id' => 'village',
        ];
    }
}
