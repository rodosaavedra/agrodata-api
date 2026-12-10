<?php

namespace App\Http\Requests;

use App\Enums\ParticipantType;
use App\Enums\PriceType;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePriceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('whatsapp')) {
            $this->merge(['whatsapp' => Phone::normalize($this->input('whatsapp')) ?? $this->input('whatsapp')]);
        }
    }

    public function rules(): array
    {
        return [
            'product' => ['required', 'string', 'exists:products,slug'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'unit' => ['required', 'string', 'exists:units,slug'],
            'price_type' => ['required', Rule::enum(PriceType::class)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'municipality_text' => ['nullable', 'string', 'max:100'],
            'participant_type' => ['required', Rule::enum(ParticipantType::class)],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'comment' => ['nullable', 'string', 'max:500'],
            'whatsapp' => ['nullable', 'regex:/^\+591[67]\d{7}$/'],
        ];
    }

    public function messages(): array
    {
        return ['whatsapp.regex' => 'Ingresa un WhatsApp boliviano válido (+591 7XXXXXXX).'];
    }
}
