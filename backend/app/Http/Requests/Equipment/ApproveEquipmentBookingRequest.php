<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;

class ApproveEquipmentBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('response_note');

        $this->merge([
            'response_note' => is_string($note) && trim($note) !== '' ? trim($note) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'response_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
