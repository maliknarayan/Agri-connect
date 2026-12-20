<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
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

        $notes = $this->input('notes');

        $this->merge([
            'recipient_name' => trim((string) $this->input('recipient_name')),
            'contact_number' => $contact,
            'delivery_address' => trim((string) $this->input('delivery_address')),
            'notes' => is_string($notes) && trim($notes) !== '' ? trim($notes) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge([
            'recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_number' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'delivery_address' => ['required', 'string', 'min:5', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ], $this->locationRules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'recipient name',
            'contact_number' => 'contact number',
            'delivery_address' => 'delivery address',
            'payment_method' => 'payment method',
            'state_id' => 'state',
            'district_id' => 'district',
            'taluka_id' => 'taluka',
            'village_id' => 'village',
        ];
    }
}
